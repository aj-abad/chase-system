<?php

namespace App\Http\Controllers;

use App\Events\EntityChanged;
use App\Http\Controllers\Concerns\ResolvesConcurrentUpdate;
use App\Models\AuditTrail;
use App\Models\CreditMemo;
use App\Models\Customer;
use App\Models\DocStatus;
use App\Models\Item;
use App\Models\PayStatus;
use App\Models\PickupAuthority;
use App\Models\PickupAuthorityItem;
use App\Services\PickupAuthorityPdfService;
use App\Services\PickupAuthorityReturnService;
use App\Services\SalesCalculationService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\DB;

class PickupAuthorityController extends Controller
{
    use ResolvesConcurrentUpdate;

    public function index(Request $request): JsonResponse
    {
        $query = PickupAuthority::with(['customer:id,name', 'salesman:id,name']);

        if ($search = $request->input('search')) {
            $query->where(function ($q) use ($search) {
                $q->where('pickup_authorities.id', 'ilike', "%{$search}%")
                    ->orWhereHas('customer', fn ($cq) => $cq->where('name', 'ilike', "%{$search}%"))
                    ->orWhereHas('salesman', fn ($sq) => $sq->where('name', 'ilike', "%{$search}%"))
                    ->orWhere('ref_no', 'ilike', "%{$search}%");
            });
        }

        if ($request->filled('doc_status_id')) {
            $query->whereIn('doc_status_id', explode(',', $request->input('doc_status_id')));
        }
        if ($request->filled('customer_id')) {
            $query->whereIn('customer_id', explode(',', $request->input('customer_id')));
        }
        if ($request->filled('salesman_id')) {
            $query->whereIn('salesman_id', explode(',', $request->input('salesman_id')));
        }
        if ($request->filled('date_from')) {
            $query->where('doc_date', '>=', $request->input('date_from'));
        }
        if ($request->filled('date_to')) {
            $query->where('doc_date', '<=', $request->input('date_to'));
        }

        $perPage = $request->input('per_page', 100);

        $sortBy = $request->input('sort_by', 'id');
        $sortDirection = $request->input('sort_direction', 'desc');
        $sortDirection = in_array($sortDirection, ['asc', 'desc']) ? $sortDirection : 'desc';

        $sortableColumns = ['id', 'doc_date', 'cm_amount', 'doc_status'];
        $relationSorts = [
            // sort key => [join table, FK on base table, related col]
            'customer' => ['customers', 'customer_id', 'name'],
        ];

        if ($sortBy === 'doc_status') {
            $query->orderByDocStatusWorkflow($sortDirection);
        } elseif (isset($relationSorts[$sortBy])) {
            [$table, $foreignKey, $relColumn] = $relationSorts[$sortBy];
            $query->leftJoin($table, "pickup_authorities.{$foreignKey}", '=', "{$table}.id")
                ->orderByRaw("{$table}.{$relColumn} {$sortDirection} nulls last")
                ->select('pickup_authorities.*');
        } elseif (in_array($sortBy, $sortableColumns)) {
            $query->orderByNullsLast($sortBy, $sortDirection);
        } else {
            $query->orderByNullsLast('id', $sortDirection);
        }

        return response()->json($query->paginate($perPage));
    }

    public function show(int $id): JsonResponse
    {
        $pickupAuthority = PickupAuthority::with(self::detailRelations())->findOrFail($id);

        return response()->json($pickupAuthority);
    }

    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate($this->headerRules());
        $request->validate($this->itemRules());

        $customer = Customer::findOrFail($validated['customer_id']);

        // No copy-on-store of customer name into `company` — the column is
        // denormalized legacy baggage and is read through the customer FK.
        $validated['customer_group_id'] = $customer->customer_group_id;
        $validated['doc_status_id'] = DocStatus::idFor('OPEN');
        $validated['created_by'] = $request->user()?->id;

        [$lineData, $headerTotals] = $this->buildLines($request->input('items'), $customer, $validated);
        $validated = array_merge($validated, $headerTotals);

        $pickupAuthority = DB::transaction(function () use ($validated, $lineData) {
            $pickupAuthority = PickupAuthority::create($validated);

            foreach ($lineData as $line) {
                $pickupAuthority->items()->create($line);
            }

            return $pickupAuthority;
        });

        return response()->json($pickupAuthority->load(self::detailRelations()), 201);
    }

    public function update(Request $request, int $id): JsonResponse
    {
        $pickupAuthority = PickupAuthority::findOrFail($id);

        if ($pickupAuthority->doc_status_name !== 'OPEN') {
            return response()->json(['message' => 'Only OPEN pickup authorities can be edited.'], 422);
        }

        if ($conflict = $this->detectUpdateConflicts($request, $pickupAuthority, array_keys($this->headerRules(true)))) {
            return $conflict;
        }

        $validated = $request->validate($this->headerRules(true));

        if ($request->has('items')) {
            $request->validate($this->itemRules());
        }

        $validated['updated_by'] = $request->user()?->id;

        DB::transaction(function () use ($pickupAuthority, $validated, $request) {
            if ($request->has('items')) {
                $customer = Customer::findOrFail($validated['customer_id'] ?? $pickupAuthority->customer_id);

                [$lineData, $headerTotals] = $this->buildLines(
                    $request->input('items'),
                    $customer,
                    array_merge($pickupAuthority->only(array_keys($this->headerRules(true))), $validated),
                );
                $validated = array_merge($validated, $headerTotals);

                // Diff/upsert line items so the audit trail reflects real changes
                // instead of a delete-and-reinsert churn. Match tiers (scoped to
                // this PA): (1) client-supplied id, (2) natural key item_id+uom,
                // (3) FIFO fallback for rare legacy duplicates.
                $existing = $pickupAuthority->items()->get()->keyBy('id');

                $byNaturalKey = [];
                foreach ($existing as $line) {
                    $byNaturalKey[$line->item_id.'|'.$line->uom][] = $line->id;
                }

                $consumed = [];
                foreach ($lineData as $index => $attrs) {
                    $payloadId = $request->input("items.$index.id");
                    $matchedId = null;

                    if ($payloadId !== null && $existing->has($payloadId) && ! isset($consumed[$payloadId])) {
                        $matchedId = $payloadId;
                    } else {
                        $key = $attrs['item_id'].'|'.$attrs['uom'];
                        while (! empty($byNaturalKey[$key])) {
                            $candidate = array_shift($byNaturalKey[$key]);
                            if (! isset($consumed[$candidate])) {
                                $matchedId = $candidate;
                                break;
                            }
                        }
                    }

                    if ($matchedId !== null) {
                        $existing[$matchedId]->update($attrs);
                        $consumed[$matchedId] = true;
                    } else {
                        $pickupAuthority->items()->create($attrs);
                    }
                }

                foreach ($existing as $existingId => $line) {
                    if (! isset($consumed[$existingId])) {
                        $line->delete();
                    }
                }
            }

            $pickupAuthority->update($validated);
        });

        EntityChanged::dispatch('pickup-authorities', $pickupAuthority->id, 'updated');

        return response()->json($pickupAuthority->fresh()->load(self::detailRelations()));
    }

    public function destroy(int $id): JsonResponse
    {
        $pickupAuthority = PickupAuthority::findOrFail($id);

        if ($pickupAuthority->doc_status_name !== 'OPEN') {
            return response()->json(['message' => 'Only OPEN pickup authorities can be deleted.'], 422);
        }

        $pickupAuthority->delete();

        return response()->json(null, 204);
    }

    /**
     * What a return against this authority may still bring back — its lines
     * with what other live credit memos have already returned taken off.
     * Powers the new-memo picker.
     */
    public function returnableLines(int $id): JsonResponse
    {
        $pa = PickupAuthority::findOrFail($id);
        if (! in_array($pa->doc_status_name, ['POSTED', 'PRINTED'], true)) {
            return response()->json(['message' => 'Only a POSTED pick-up authority can be returned against.'], 422);
        }

        return response()->json(['data' => PickupAuthorityReturnService::returnableLines($pa)]);
    }

    public function post(int $id, Request $request): JsonResponse
    {
        $pickupAuthority = PickupAuthority::findOrFail($id);

        if (! in_array($pickupAuthority->doc_status_name, ['OPEN', 'PRINTED'])) {
            return response()->json(['message' => 'Only OPEN or PRINTED pickup authorities can be posted.'], 422);
        }

        $fromStatus = $pickupAuthority->doc_status_name;

        DB::transaction(function () use ($pickupAuthority, $request, $fromStatus) {
            $pickupAuthority->update([
                'doc_status_id' => DocStatus::idFor('POSTED'),
                // Enter the memo pay-status domain — the customer's credit is
                // owed but not yet collected. claim() advances this to CLAIMED.
                'pay_status_id' => PayStatus::idFor('UNCLAIMED'),
                'posted_at' => now(),
                'posted_by_id' => $request->user()?->id,
                'updated_by' => $request->user()?->id,
            ]);

            $pickupAuthority->logAuditAction(
                'posted',
                ['doc_status' => $fromStatus],
                ['doc_status' => 'POSTED'],
            );
        });

        EntityChanged::dispatch('pickup-authorities', $pickupAuthority->id, 'updated');

        return response()->json($pickupAuthority->fresh()->load(self::detailRelations()));
    }

    /**
     * Mark a posted pickup authority's credit as CLAIMED by the customer.
     *
     * One-way memo transition (UNCLAIMED → CLAIMED), audited like post/cancel.
     * There is no unclaim — mirror the rest of the memo family, which has no
     * reverse path.
     */
    public function claim(int $id, Request $request): JsonResponse
    {
        $pickupAuthority = PickupAuthority::findOrFail($id);

        if (! in_array($pickupAuthority->doc_status_name, ['POSTED', 'PRINTED'])) {
            return response()->json(['message' => 'Only POSTED or PRINTED pickup authorities can be claimed.'], 422);
        }

        if ($pickupAuthority->pay_status_name !== 'UNCLAIMED') {
            return response()->json(['message' => 'This pickup authority is not UNCLAIMED.'], 422);
        }

        $pickupAuthority->update([
            'pay_status_id' => PayStatus::idFor('CLAIMED'),
            'updated_by' => $request->user()?->id,
        ]);

        $pickupAuthority->logAuditAction(
            'claimed',
            ['pay_status' => 'UNCLAIMED'],
            ['pay_status' => 'CLAIMED'],
        );

        EntityChanged::dispatch('pickup-authorities', $pickupAuthority->id, 'claimed');

        return response()->json($pickupAuthority->fresh()->load(self::detailRelations()));
    }

    public function cancel(int $id, Request $request): JsonResponse
    {
        $request->validate([
            'cancelled_reason' => ['required', 'string', 'max:30'],
        ]);

        $pickupAuthority = PickupAuthority::findOrFail($id);

        if ($pickupAuthority->doc_status_name !== 'OPEN') {
            return response()->json(['message' => 'Only OPEN pickup authorities can be cancelled. Unpost first if POSTED or PRINTED.'], 422);
        }

        $fromStatus = $pickupAuthority->doc_status_name;

        $pickupAuthority->update([
            'doc_status_id' => DocStatus::idFor('CANCELLED'),
            'cancelled_reason' => $request->input('cancelled_reason'),
            'updated_by' => $request->user()?->id,
        ]);

        $pickupAuthority->logAuditAction(
            'cancelled',
            ['doc_status' => $fromStatus],
            ['doc_status' => 'CANCELLED'],
            ['reason' => $request->input('cancelled_reason')],
        );

        EntityChanged::dispatch('pickup-authorities', $pickupAuthority->id, 'updated');

        return response()->json($pickupAuthority->fresh()->load(self::detailRelations()));
    }

    public function unpost(int $id, Request $request): JsonResponse
    {
        $request->validate([
            'unposted_reason' => ['required', 'string', 'max:30'],
        ]);

        $pickupAuthority = PickupAuthority::findOrFail($id);

        // PRINTED is treated like POSTED for reversal actions — both are
        // "committed" states that can be rolled back to OPEN.
        if (! in_array($pickupAuthority->doc_status_name, ['POSTED', 'PRINTED'])) {
            return response()->json(['message' => 'Only POSTED or PRINTED pickup authorities can be unposted.'], 422);
        }

        // Downstream guard — block if any credit memo generated from this
        // pickup authority is already POSTED. Credit memos only reach
        // OPEN/POSTED/CANCELLED (no PRINTED), so POSTED is the only blocking
        // state. The pickup_authority_id link is backfilled from legacy
        // ref_no by etl:link-pickup-authorities.
        $blockingCmIds = CreditMemo::where('pickup_authority_id', $pickupAuthority->id)
            ->where('doc_status_id', DocStatus::idFor('POSTED'))
            ->pluck('id', 'id')
            ->map(fn ($legacy, $cmId) => $legacy ?? $cmId)
            ->values()
            ->all();

        if (! empty($blockingCmIds)) {
            return response()->json([
                'message' => 'Cannot unpost, this pickup authority is used by posted credit memo(s) '
                    .implode(', ', $blockingCmIds).'.',
            ], 422);
        }

        // TODO(rbac): gate on unpost permission bit when RBAC enforcement ships.

        $fromStatus = $pickupAuthority->doc_status_name;

        DB::transaction(function () use ($pickupAuthority, $request, $fromStatus) {
            $pickupAuthority->update([
                'doc_status_id' => DocStatus::idFor('OPEN'),
                'posted_at' => null,
                'posted_by_id' => null,
                'updated_by' => $request->user()?->id,
            ]);

            $pickupAuthority->logAuditAction(
                'unposted',
                ['doc_status' => $fromStatus],
                ['doc_status' => 'OPEN'],
                ['reason' => $request->input('unposted_reason')],
            );
        });

        EntityChanged::dispatch('pickup-authorities', $pickupAuthority->id, 'updated');

        return response()->json($pickupAuthority->fresh()->load(self::detailRelations()));
    }

    /**
     * Audit history for a pickup authority — creator + timestamps + event trail.
     *
     * Separated from show() so the main detail payload stays lean; the UI
     * fetches this lazily when rendering the audit log section.
     */
    public function auditTrails(int $id): JsonResponse
    {
        $pickupAuthority = PickupAuthority::findOrFail($id);
        $pickupAuthority->load('creator:id,name,code');

        $columns = ['id', 'user_id', 'action', 'old_values', 'new_values', 'metadata', 'created_at', 'auditable_type', 'auditable_id'];

        $parentEvents = $pickupAuthority->auditTrails()
            ->with('user:id,name')
            ->get($columns);

        // Line-item audits live on the PickupAuthorityItem morph. Match
        // surviving lines by auditable_id (an `updated` event snapshots only the
        // changed columns, not the unchanged pickup_authority_id, so a JSON
        // lookup alone misses edits) and deleted lines by the JSON
        // pickup_authority_id that the created/deleted snapshots carry.
        $itemIds = $pickupAuthority->items()->pluck('id');

        $itemEvents = AuditTrail::query()
            ->with('user:id,name')
            ->where('auditable_type', (new PickupAuthorityItem)->getMorphClass())
            ->where(function ($q) use ($id, $itemIds) {
                $q->whereIn('auditable_id', $itemIds)
                    ->orWhereRaw("(new_values->>'pickup_authority_id')::int = ?", [$id])
                    ->orWhereRaw("(old_values->>'pickup_authority_id')::int = ?", [$id]);
            })
            ->get($columns);

        $events = $parentEvents->concat($itemEvents)
            ->sortByDesc(fn ($e) => [$e->created_at->getTimestamp(), $e->id])
            ->values();

        return response()->json([
            'creator' => $pickupAuthority->creator,
            'created_at' => $pickupAuthority->created_at,
            'updated_at' => $pickupAuthority->updated_at,
            'events' => $events,
        ]);
    }

    /**
     * Print the pickup authority (placeholder PDF). Transitions OPEN/POSTED to
     * PRINTED; a later print of a PRINTED doc is logged as a reprint.
     */
    public function print(int $id, Request $request): Response|JsonResponse
    {
        $pickupAuthority = PickupAuthority::findOrFail($id);
        $status = $pickupAuthority->doc_status_name;

        if (in_array($status, ['OPEN', 'POSTED', 'PRINTED'], true)) {
            $action = $pickupAuthority->lastAuditedAt('printed') ? 'reprinted' : 'printed';

            if ($status !== 'PRINTED') {
                $pickupAuthority->update([
                    'doc_status_id' => DocStatus::idFor('PRINTED'),
                    'updated_by' => $request->user()?->id,
                ]);
                $pickupAuthority->logAuditAction($action, ['doc_status' => $status], ['doc_status' => 'PRINTED']);
            } else {
                $pickupAuthority->logAuditAction($action);
            }

            EntityChanged::dispatch('pickup-authorities', $pickupAuthority->id, 'updated');

            return self::pdfResponse(PickupAuthorityPdfService::generate($pickupAuthority->fresh()), $pickupAuthority->id);
        }

        if (app()->environment('local', 'development')) {
            return self::pdfResponse(PickupAuthorityPdfService::generate($pickupAuthority), $pickupAuthority->id);
        }

        return response()->json(['message' => 'This pickup authority cannot be printed.'], 422);
    }

    private static function pdfResponse(string $content, int|string $id): Response
    {
        return response($content, 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => "inline; filename=\"PA-{$id}.pdf\"",
        ]);
    }

    /**
     * Build persisted line rows + recalculated header totals from the request
     * line payload. Shared by store() and update() so the calculation logic
     * stays in one place. Returns [array $lineData, array $headerTotals].
     */
    private function buildLines(array $items, Customer $customer, array $header): array
    {
        $lineData = [];
        $lineTotals = [];

        foreach ($items as $index => $lineInput) {
            $item = Item::findOrFail($lineInput['item_id']);
            $uom = $lineInput['uom'];

            $convFieldMap = ['PC' => null, 'CS' => 'case_conversion', 'WH' => 'whole_conversion'];
            $conversion = $uom === 'PC' ? 1 : ($item->{$convFieldMap[$uom]} ?? 1);

            $d1 = (float) ($lineInput['disc_1'] ?? 0);
            $d2 = (float) ($lineInput['disc_2'] ?? 0);
            $d3 = (float) ($lineInput['disc_3'] ?? 0);
            $d4 = (float) ($lineInput['disc_4'] ?? 0);
            $d5 = (float) ($lineInput['disc_5'] ?? 0);

            $calc = SalesCalculationService::calculateLineTotal(
                (float) $lineInput['qty'], (float) $lineInput['price'],
                $d1, $d2, $d3, $d4, $d5,
            );

            $lineTotals[] = $calc;

            $lineData[] = [
                'line_number' => $index + 1,
                'item_id' => $item->id,
                'item_description' => $item->short_description ?? $item->description,
                'price_level' => $customer->price_matrix ?? 4,
                'qty' => $lineInput['qty'],
                'uom' => $uom,
                'conversion' => $conversion,
                'price' => $lineInput['price'],
                'amount' => $calc['amount'],
                'gross' => $calc['gross'],
                'vat' => $calc['vat'],
                'disc_code' => 1,
                'disc_1' => $d1,
                'disc_2' => $d2,
                'disc_3' => $d3,
                'disc_4' => $d4,
                'disc_5' => $d5,
                'disc_amount' => $calc['disc_amount'],
                'disc_total' => $calc['disc_amount'],
                'net_cost' => $item->cost_net ?? 0,
                'unit_net_cost' => $item->cost_net ?? 0,
                'supplier_id' => $item->supplier_id,
                'supplier_cost' => $item->supplier_cost ?? 0,
                'item_type' => $item->type,
                'taxable' => $item->taxable,
                'with_serial' => $item->with_serial,
                'with_expiry' => $item->with_expiry,
                'ret_type' => $lineInput['ret_type'] ?? ($header['doc_type'] ?? null),
                'location' => $header['location'] ?? 'BAD ORDER',
            ];
        }

        // Header-level cascading discounts (pdisc_1..5 + additional_disc).
        $headerCalc = SalesCalculationService::calculateHeaderTotals(
            $lineTotals,
            (float) ($header['pdisc_1'] ?? 0),
            (float) ($header['pdisc_2'] ?? 0),
            (float) ($header['pdisc_3'] ?? 0),
            (float) ($header['pdisc_4'] ?? 0),
            (float) ($header['pdisc_5'] ?? 0),
            (float) ($header['additional_disc'] ?? 0),
        );

        $headerTotals = [
            'gross_amount' => $headerCalc['gross_amount'],
            'item_amount' => $headerCalc['item_amount'],
            'disc_amount' => $headerCalc['discount_amount'],
            'item_disc_amount' => array_sum(array_column($lineTotals, 'disc_amount')),
            'cm_amount' => $headerCalc['final_amount'],
            'cm_vat' => $headerCalc['vat'],
            'cm_qty' => array_sum(array_column($items, 'qty')),
            'cm_cost' => array_sum(array_map(
                fn ($line, $input) => ($line['net_cost'] ?? 0) * (float) $input['qty'],
                $lineData,
                $items,
            )),
        ];

        return [$lineData, $headerTotals];
    }

    /**
     * Relations + column selections returned by detail-shaped responses
     * (show, store, update, post, cancel, unpost). Keep the item columns in
     * sync with the fields consumed by the client detail page — anything not
     * listed here is server-side-only and is recalculated on update from
     * item_id + qty + uom + price + discounts.
     */
    private static function detailRelations(): array
    {
        return [
            'customer:id,name',
            'salesman:id,name',
            'items:id,pickup_authority_id,item_id,item_description,uom,qty,price,'
                .'disc_1,disc_2,disc_3,disc_4,disc_5,disc_amount,amount,gross,vat,ret_type',
            'items.item:id,code,description,short_description',
            'creditMemos:id,pickup_authority_id,doc_status_id,id,cm_date,cm_amount',
        ];
    }

    /**
     * Header validation, shared between store() and update(). On update the
     * required fields relax to `sometimes` so partial payloads are accepted.
     */
    private function headerRules(bool $isUpdate = false): array
    {
        return [
            'doc_date' => [$isUpdate ? 'sometimes' : 'required', 'date'],
            'doc_type' => ['nullable', 'in:B.O.,GOOD,LOOSE'],
            'customer_id' => [$isUpdate ? 'sometimes' : 'required', 'exists:customers,id'],
            'salesman_id' => ['nullable', 'integer', 'exists:salesmen,id'],
            'location' => ['nullable', 'in:STOCKROOM,SELLING AREA,BAD ORDER'],
            'ref_no' => ['nullable', 'string', 'max:15'],
            'ref_date' => ['nullable', 'date'],
            'si_number' => ['nullable', 'integer'],
            'si_date' => ['nullable', 'date'],
            'due_date' => ['nullable', 'date'],
            'remarks' => ['nullable', 'string', 'max:100'],
            'pdisc_1' => ['nullable', 'numeric'],
            'pdisc_2' => ['nullable', 'numeric'],
            'pdisc_3' => ['nullable', 'numeric'],
            'pdisc_4' => ['nullable', 'numeric'],
            'pdisc_5' => ['nullable', 'numeric'],
            'additional_disc' => ['nullable', 'numeric'],
        ];
    }

    private function itemRules(): array
    {
        return [
            'items' => ['required', 'array', 'min:1'],
            'items.*.id' => ['nullable', 'integer'],
            'items.*.item_id' => ['required', 'exists:items,id'],
            'items.*.qty' => ['required', 'numeric', 'gt:0'],
            'items.*.uom' => ['required', 'string', 'in:PC,CS,WH'],
            'items.*.price' => ['required', 'numeric', 'min:0'],
            'items.*.ret_type' => ['nullable', 'in:B.O.,GOOD,LOOSE'],
            'items.*.disc_1' => ['nullable', 'numeric'],
            'items.*.disc_2' => ['nullable', 'numeric'],
            'items.*.disc_3' => ['nullable', 'numeric'],
            'items.*.disc_4' => ['nullable', 'numeric'],
            'items.*.disc_5' => ['nullable', 'numeric'],
        ];
    }
}
