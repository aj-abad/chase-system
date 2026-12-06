<?php

namespace App\Http\Controllers;

use App\Events\EntityChanged;
use App\Http\Controllers\Concerns\ResolvesConcurrentUpdate;
use App\Models\AuditTrail;
use App\Models\Customer;
use App\Models\DocStatus;
use App\Models\Item;
use App\Models\OrderSlip;
use App\Models\OrderSlipItem;
use App\Models\Picklist;
use App\Models\PicklistLine;
use App\Models\SalesInvoice;
use App\Models\WarehouseManifestDocument;
use App\Services\OrderSlipFactory;
use App\Services\OrderSlipPdfService;
use App\Services\SalesCalculationService;
use FPDF;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\DB;

class OrderSlipController extends Controller
{
    use ResolvesConcurrentUpdate;

    public function index(Request $request): JsonResponse
    {
        $query = OrderSlip::with(['customer:id,name', 'salesman:id,name']);

        if ($search = $request->input('search')) {
            $query->where(function ($q) use ($search) {
                $q->where('order_slips.id', 'ilike', "%{$search}%")
                    ->orWhereHas('customer', fn ($cq) => $cq->where('name', 'ilike', "%{$search}%"))
                    ->orWhere(fn ($sq) => $sq
                        ->whereNull('customer_id')
                        ->where('order_slips.company', 'ilike', "%{$search}%"))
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
            $query->where('os_date', '>=', $request->input('date_from'));
        }
        if ($request->filled('date_to')) {
            $query->where('os_date', '<=', $request->input('date_to'));
        }

        $perPage = $request->input('per_page', 100);

        $sortBy = $request->input('sort_by', 'id');
        $sortDirection = $request->input('sort_direction', 'desc');
        $sortDirection = in_array($sortDirection, ['asc', 'desc']) ? $sortDirection : 'desc';

        $sortableColumns = ['id', 'os_date', 'os_amount', 'doc_status'];
        $relationSorts = [
            // sort key => [join table, FK on base table, related col, base-table fallback col]
            'customer' => ['customers', 'customer_id', 'name', 'company'],
        ];

        if ($sortBy === 'doc_status') {
            $query->orderByDocStatusWorkflow($sortDirection);
        } elseif (isset($relationSorts[$sortBy])) {
            [$table, $foreignKey, $relColumn, $fallbackColumn] = $relationSorts[$sortBy];
            $query->leftJoin($table, "order_slips.{$foreignKey}", '=', "{$table}.id")
                ->orderByRaw("COALESCE({$table}.{$relColumn}, order_slips.{$fallbackColumn}) {$sortDirection} nulls last")
                ->select('order_slips.*');
        } elseif (in_array($sortBy, $sortableColumns)) {
            $query->orderByNullsLast($sortBy, $sortDirection);
        } else {
            $query->orderByNullsLast('id', $sortDirection);
        }

        return response()->json($query->paginate($perPage));
    }

    /**
     * Lookup endpoint for the picklist new-mode order-slip picker.
     * Returns POSTED + PRINTED order slips that are not already linked to a
     * non-cancelled picklist. Minimal payload — just what the picker row needs.
     */
    public function picklistEligible(Request $request): JsonResponse
    {
        $eligibleStatusIds = DocStatus::whereIn('name', ['POSTED', 'PRINTED'])->pluck('id');
        $query = OrderSlip::query()
            ->with('customer:id,name')
            ->whereIn('doc_status_id', $eligibleStatusIds)
            ->whereHas('items', fn ($q) => $q->where('os_qty', '>', 0))
            ->whereDoesntHave('picklists', fn ($q) => $q->whereIn('picklists.doc_status_id', array_filter(array_map(
                fn ($status) => DocStatus::idFor($status), ['OPEN', 'POSTED', 'PRINTED'],
            ))));

        if ($search = $request->input('search')) {
            $query->where(function ($q) use ($search) {
                $q->where('order_slips.id', 'ilike', "%{$search}%")
                    ->orWhereHas('customer', fn ($cq) => $cq->where('name', 'ilike', "%{$search}%"));
            });
        }

        $orderSlips = $query
            ->orderByDesc('id')
            ->limit(20)
            ->get(['id', 'customer_id', 'os_date', 'os_amount', 'doc_status_id']);

        return response()->json($orderSlips);
    }

    public function show(int $id): JsonResponse
    {
        $orderSlip = OrderSlip::with(self::detailRelations())->findOrFail($id);

        return response()->json($orderSlip);
    }

    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate($this->headerRules());
        $request->validate([
            'items' => ['required', 'array', 'min:1'],
            'items.*.item_id' => ['required', 'exists:items,id'],
            'items.*.qty' => ['required', 'numeric', 'gt:0'],
            'items.*.uom' => ['required', 'string', 'in:PC,CS,WH'],
            'items.*.price' => ['required', 'numeric', 'min:0'],
            'items.*.discount_1' => ['nullable', 'numeric'],
            'items.*.discount_2' => ['nullable', 'numeric'],
            'items.*.discount_3' => ['nullable', 'numeric'],
            'items.*.discount_4' => ['nullable', 'numeric'],
            'items.*.discount_5' => ['nullable', 'numeric'],
            'items.*.discount_additional' => ['nullable', 'numeric'],
        ]);

        $requestKey = $request->header('Idempotency-Key');
        $request->validate(['submission_key' => ['prohibited']]);
        abort_if($requestKey !== null && (strlen($requestKey) > 100 || strlen($requestKey) < 16), 422, 'Invalid submission key.');
        $key = $requestKey ? hash('sha256', $request->user()?->id.'|'.$requestKey) : null;
        $orderSlip = DB::transaction(function () use ($validated, $request, $key) {
            if ($key) {
                DB::select('SELECT pg_advisory_xact_lock(hashtextextended(?, 0))', [$key]);
                if ($existing = OrderSlip::where('submission_key', $key)->first()) {
                    return $existing;
                }
                $validated['submission_key'] = $key;
            }

            return app(OrderSlipFactory::class)->create($validated, $request->input('items'), $request->user()?->id);
        });

        return response()->json($orderSlip->load(self::detailRelations()), 201);
    }

    public function update(Request $request, int $id): JsonResponse
    {
        $orderSlip = OrderSlip::findOrFail($id);

        if ($orderSlip->doc_status_name !== 'OPEN') {
            return response()->json(['message' => 'Only OPEN order slips can be edited.'], 422);
        }

        if ($conflict = $this->detectUpdateConflicts($request, $orderSlip, array_keys($this->headerRules(true)))) {
            return $conflict;
        }

        $validated = $request->validate($this->headerRules(true));

        if ($request->has('items')) {
            $request->validate([
                'items' => ['required', 'array', 'min:1'],
                'items.*.id' => ['nullable', 'integer'],
                'items.*.item_id' => ['required', 'exists:items,id'],
                'items.*.qty' => ['required', 'numeric', 'gt:0'],
                'items.*.uom' => ['required', 'string', 'in:PC,CS,WH'],
                'items.*.price' => ['required', 'numeric', 'min:0'],
                'items.*.discount_1' => ['nullable', 'numeric'],
                'items.*.discount_2' => ['nullable', 'numeric'],
                'items.*.discount_3' => ['nullable', 'numeric'],
                'items.*.discount_4' => ['nullable', 'numeric'],
                'items.*.discount_5' => ['nullable', 'numeric'],
                'items.*.discount_additional' => ['nullable', 'numeric'],
            ]);
        }

        $validated['updated_by'] = $request->user()?->id;

        DB::transaction(function () use ($orderSlip, $validated, $request) {
            if ($request->has('items')) {
                $customer = Customer::findOrFail($validated['customer_id'] ?? $orderSlip->customer_id);

                $lineData = [];
                $lineTotals = [];

                foreach ($request->input('items') as $index => $lineInput) {
                    $item = Item::findOrFail($lineInput['item_id']);
                    $uom = $lineInput['uom'];

                    $convFieldMap = ['PC' => null, 'CS' => 'case_conversion', 'WH' => 'whole_conversion'];
                    $conversion = $uom === 'PC' ? 1 : ($item->{$convFieldMap[$uom]} ?? 1);

                    $d1 = (float) ($lineInput['discount_1'] ?? 0);
                    $d2 = (float) ($lineInput['discount_2'] ?? 0);
                    $d3 = (float) ($lineInput['discount_3'] ?? 0);
                    $d4 = (float) ($lineInput['discount_4'] ?? 0);
                    $d5 = (float) ($lineInput['discount_5'] ?? 0);
                    $dA = (float) ($lineInput['discount_additional'] ?? 0);

                    $calc = SalesCalculationService::calculateLineTotal(
                        (float) $lineInput['qty'], (float) $lineInput['price'],
                        $d1, $d2, $d3, $d4, $d5, $dA,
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
                        'discount_code' => 1,
                        'discount_1' => $d1,
                        'discount_2' => $d2,
                        'discount_3' => $d3,
                        'discount_4' => $d4,
                        'discount_5' => $d5,
                        'discount_additional' => $dA,
                        'discount_amount' => $calc['disc_amount'],
                        'net_cost' => $item->cost_net ?? 0,
                        'unit_net_cost' => $item->cost_net ?? 0,
                        'supplier_id' => $item->supplier_id,
                        'supplier_cost' => $item->supplier_cost ?? 0,
                        'item_type' => $item->type,
                        'taxable' => $item->taxable,
                        'with_serial' => $item->with_serial,
                        'with_expiry' => $item->with_expiry,
                        'location' => $validated['location'] ?? $orderSlip->location ?? 'STOCKROOM',
                    ];
                }

                // Recalculate header totals (order slips don't support header discounts)
                $headerCalc = SalesCalculationService::calculateHeaderTotals($lineTotals);

                $validated['gross_amount'] = $headerCalc['gross_amount'];
                $validated['item_amount'] = $headerCalc['item_amount'];
                $validated['item_discount_amount'] = array_sum(array_column($lineTotals, 'disc_amount'));
                $validated['os_amount'] = $headerCalc['final_amount'];
                $validated['os_vat'] = $headerCalc['vat'];
                $validated['os_qty'] = array_sum(array_column($request->input('items'), 'qty'));
                $validated['balance'] = $headerCalc['final_amount'] - ($orderSlip->pay_amount ?? 0);

                // Diff/upsert line items so the audit trail reflects real changes
                // instead of a delete-and-reinsert churn. Match tiers (scoped to
                // this OS): (1) client-supplied id, (2) natural key item_id+uom,
                // (3) FIFO fallback for rare legacy duplicates.
                $existing = $orderSlip->items()->get()->keyBy('id');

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
                        $orderSlip->items()->create($attrs);
                    }
                }

                foreach ($existing as $id => $line) {
                    if (! isset($consumed[$id])) {
                        $line->delete();
                    }
                }
            }

            $orderSlip->update($validated);
        });

        return response()->json($orderSlip->fresh()->load(self::detailRelations()));
    }

    public function destroy(int $id): JsonResponse
    {
        $orderSlip = OrderSlip::findOrFail($id);

        if ($orderSlip->doc_status_name !== 'OPEN') {
            return response()->json(['message' => 'Only OPEN order slips can be deleted.'], 422);
        }

        // An OPEN order slip can still be consolidated into a picklist (posted,
        // picked up by a picklist, then unposted) — deleting it would leave the
        // picklist line dangling. Only cancelled picklists release the reference.
        $picklistIds = Picklist::whereIn('id', PicklistLine::where('order_slip_id', $orderSlip->id)->select('picklist_id'))
            ->where('doc_status_id', '!=', DocStatus::idFor('CANCELLED'))
            ->pluck('id', 'id')
            ->map(fn ($legacy, $id) => $legacy ?? $id)
            ->values()
            ->all();

        if (! empty($picklistIds)) {
            return response()->json([
                'message' => 'Cannot delete, this order slip belongs to picklist(s) '
                    .implode(', ', $picklistIds).'.',
            ], 422);
        }

        $orderSlip->delete();

        return response()->json(null, 204);
    }

    /** Print the slip or append it to the order-slip batch currently being rendered. */
    public function print(int $id, Request $request, ?FPDF $batchPdf = null): Response|JsonResponse
    {
        $orderSlip = OrderSlip::findOrFail($id);

        $status = $orderSlip->doc_status_name;
        $isDev = app()->environment('local', 'development');

        if ($status === 'OPEN' || $status === 'POSTED') {
            // Generate PDF inside the transaction — if it fails, the status change rolls back
            $response = DB::transaction(function () use ($orderSlip, $request, $status, $batchPdf) {
                if ($status === 'OPEN') {
                    $this->post($orderSlip->id, $request);
                }

                $response = self::printResponse($orderSlip, $batchPdf);

                $orderSlip->update([
                    'doc_status_id' => DocStatus::idFor('PRINTED'),
                    'updated_by' => $request->user()?->id,
                ]);

                $orderSlip->logAuditAction('printed');

                return $response;
            });

            EntityChanged::dispatch('order-slips', $orderSlip->id, 'updated');

            return $response;
        }

        if ($status === 'PRINTED' && ($isDev || $orderSlip->lastAuditedAt('printed')?->diffInMinutes(now()) <= 60)) {
            $orderSlip->logAuditAction('reprinted');

            return self::printResponse($orderSlip, $batchPdf);
        }

        if ($isDev) {
            return self::printResponse($orderSlip, $batchPdf);
        }

        return response()->json(['message' => 'This order slip cannot be printed.'], 422);
    }

    private static function printResponse(OrderSlip $orderSlip, ?FPDF $batchPdf): Response
    {
        if ($batchPdf !== null) {
            OrderSlipPdfService::append($batchPdf, $orderSlip);

            return response()->noContent();
        }

        return response(OrderSlipPdfService::generate($orderSlip), 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => "inline; filename=\"OS-{$orderSlip->id}.pdf\"",
        ]);
    }

    /**
     * Relations + column selections returned by detail-shaped responses
     * (show, store, update, post, cancel). Keep the item columns in sync
     * with the fields consumed by LineItemTable / ReadOnlyRow / DocumentTotals
     * on the client — anything not listed here is server-side-only and is
     * recalculated on update from item_id + qty + uom + price + discounts.
     */
    private static function detailRelations(): array
    {
        return [
            'customer:id,name',
            'salesman:id,name',
            'items:id,order_slip_id,item_id,item_description,uom,qty,price,'
                .'discount_1,discount_2,discount_3,discount_4,discount_5,discount_additional,'
                .'amount,gross,vat',
            'items.item:id,code,description,short_description,'
                .'piece_barcode,case_barcode,case_conversion,whole_barcode,whole_conversion',
            'picklists:id,doc_status_id,id,picklist_date',
            'warehouseManifestDocuments:id,os_number,doc_status_id,id,doc_date',
            'salesInvoices:id,os_number,doc_status_id,id,si_date,si_number',
        ];
    }

    /**
     * Audit history for an order slip — creator + timestamps + full event trail.
     *
     * Separated from show() so the main detail payload stays lean; the UI
     * fetches this lazily when rendering the audit log section.
     */
    public function auditTrails(int $id): JsonResponse
    {
        $orderSlip = OrderSlip::findOrFail($id);
        $orderSlip->load('creator:id,name,code');

        $columns = ['id', 'user_id', 'action', 'old_values', 'new_values', 'metadata', 'created_at', 'auditable_type', 'auditable_id'];

        $parentEvents = $orderSlip->auditTrails()
            ->with('user:id,name')
            ->get($columns);

        // Line-item audits live on the OrderSlipItem morph. Match surviving
        // lines by auditable_id (an `updated` event snapshots only the changed
        // columns, not the unchanged order_slip_id, so a JSON lookup alone
        // misses edits) and deleted lines by the JSON order_slip_id that the
        // created/deleted snapshots carry.
        $itemIds = $orderSlip->items()->pluck('id');

        $itemEvents = AuditTrail::query()
            ->with('user:id,name')
            ->where('auditable_type', (new OrderSlipItem)->getMorphClass())
            ->where(function ($q) use ($id, $itemIds) {
                $q->whereIn('auditable_id', $itemIds)
                    ->orWhereRaw("(new_values->>'order_slip_id')::int = ?", [$id])
                    ->orWhereRaw("(old_values->>'order_slip_id')::int = ?", [$id]);
            })
            ->get($columns);

        $events = $parentEvents->concat($itemEvents)
            ->sortByDesc(fn ($e) => [$e->created_at->getTimestamp(), $e->id])
            ->values();

        return response()->json([
            'creator' => $orderSlip->creator,
            'created_at' => $orderSlip->created_at,
            'updated_at' => $orderSlip->updated_at,
            'events' => $events,
        ]);
    }

    public function post(int $id, Request $request): JsonResponse
    {
        $orderSlip = OrderSlip::findOrFail($id);

        if (! in_array($orderSlip->doc_status_name, ['OPEN', 'PRINTED'])) {
            return response()->json(['message' => 'Only OPEN or PRINTED order slips can be posted.'], 422);
        }

        $fromStatus = $orderSlip->doc_status_name;

        DB::transaction(function () use ($orderSlip, $request, $fromStatus) {
            // Set outstanding qty on each line
            foreach ($orderSlip->items as $item) {
                $item->update([
                    'os_qty' => $item->qty,
                    'os_conversion' => $item->conversion,
                ]);
            }

            $orderSlip->update([
                'doc_status_id' => DocStatus::idFor('POSTED'),
                'updated_by' => $request->user()?->id,
            ]);

            $orderSlip->logAuditAction(
                'posted',
                ['doc_status' => $fromStatus],
                ['doc_status' => 'POSTED'],
            );
        });

        return response()->json($orderSlip->fresh()->load(self::detailRelations()));
    }

    public function cancel(int $id, Request $request): JsonResponse
    {
        $request->validate([
            'cancelled_reason' => ['required', 'string', 'max:30'],
        ]);

        $orderSlip = OrderSlip::findOrFail($id);

        if ($orderSlip->doc_status_name !== 'OPEN') {
            return response()->json(['message' => 'Only OPEN order slips can be cancelled. Unpost first if POSTED or PRINTED.'], 422);
        }

        $fromStatus = $orderSlip->doc_status_name;

        $orderSlip->update([
            'doc_status_id' => DocStatus::idFor('CANCELLED'),
            'cancelled_reason' => $request->input('cancelled_reason'),
            'updated_by' => $request->user()?->id,
        ]);

        $orderSlip->logAuditAction(
            'cancelled',
            ['doc_status' => $fromStatus],
            ['doc_status' => 'CANCELLED'],
            ['reason' => $request->input('cancelled_reason')],
        );

        return response()->json($orderSlip->fresh()->load(self::detailRelations()));
    }

    public function unpost(int $id, Request $request): JsonResponse
    {
        $request->validate([
            'unposted_reason' => ['required', 'string', 'max:30'],
        ]);

        $orderSlip = OrderSlip::findOrFail($id);

        // PRINTED is treated like POSTED for reversal actions — both are
        // considered "committed" states that can be rolled back to OPEN.
        if (! in_array($orderSlip->doc_status_name, ['POSTED', 'PRINTED'])) {
            return response()->json(['message' => 'Only POSTED or PRINTED order slips can be unposted.'], 422);
        }

        // Downstream guard — block if any referencing picklist, WRR document,
        // or sales invoice is POSTED or PRINTED. Lesser states don't block.
        // PRINTED order slips won't have downstream references yet, but the
        // check is cheap and keeps the code uniform.
        $blockedIds = [DocStatus::idFor('POSTED'), DocStatus::idFor('PRINTED')];

        $blockedBy = [];

        $picklistIds = Picklist::whereIn('id', PicklistLine::where('order_slip_id', $orderSlip->id)->select('picklist_id'))
            ->whereIn('doc_status_id', $blockedIds)
            ->pluck('id', 'id')
            ->map(fn ($legacy, $id) => $legacy ?? $id)
            ->values()
            ->all();

        if (! empty($picklistIds)) {
            $blockedBy[] = 'picklist(s) '.implode(', ', $picklistIds);
        }

        $wrrIds = WarehouseManifestDocument::where('os_number', $orderSlip->id)
            ->whereIn('doc_status_id', $blockedIds)
            ->pluck('id', 'id')
            ->map(fn ($legacy, $id) => $legacy ?? $id)
            ->values()
            ->all();

        if (! empty($wrrIds)) {
            $blockedBy[] = 'warehouse release report(s) '.implode(', ', $wrrIds);
        }

        $siIds = SalesInvoice::where('os_number', $orderSlip->id)
            ->whereIn('doc_status_id', $blockedIds)
            ->pluck('id', 'id')
            ->map(fn ($legacy, $id) => $legacy ?? $id)
            ->values()
            ->all();

        if (! empty($siIds)) {
            $blockedBy[] = 'sales invoice(s) '.implode(', ', $siIds);
        }

        if (! empty($blockedBy)) {
            return response()->json([
                'message' => 'Cannot unpost, this order slip is used by posted '
                    .implode('; ', $blockedBy).'.',
            ], 422);
        }

        // TODO(rbac): gate on unpost permission bit when RBAC enforcement ships.

        $fromStatus = $orderSlip->doc_status_name;

        DB::transaction(function () use ($orderSlip, $request, $fromStatus) {
            // Reverse per-line outstanding qty set by post().
            // For PRINTED → OPEN these columns are already null (print()
            // doesn't touch line items), so this is a no-op on that path.
            foreach ($orderSlip->items as $item) {
                $item->update([
                    'os_qty' => null,
                    'os_conversion' => null,
                ]);
            }

            $orderSlip->update([
                'doc_status_id' => DocStatus::idFor('OPEN'),
                'updated_by' => $request->user()?->id,
            ]);

            $orderSlip->logAuditAction(
                'unposted',
                ['doc_status' => $fromStatus],
                ['doc_status' => 'OPEN'],
                ['reason' => $request->input('unposted_reason')],
            );
        });

        return response()->json($orderSlip->fresh()->load(self::detailRelations()));
    }

    private function headerRules(bool $isUpdate = false): array
    {
        return [
            'os_date' => [$isUpdate ? 'sometimes' : 'required', 'date'],
            'delivery_date' => ['nullable', 'date'],
            'ref_no' => ['nullable', 'string', 'max:15'],
            'ref_date' => ['nullable', 'date'],
            'location' => ['nullable', 'in:STOCKROOM,SELLING AREA'],
            'customer_id' => [$isUpdate ? 'sometimes' : 'required', 'exists:customers,id'],
            'salesman_id' => [$isUpdate ? 'sometimes' : 'required', 'integer', 'exists:salesmen,id'],
            'vehicle' => ['nullable', 'string', 'max:15'],
            'vehicle_description' => ['nullable', 'string', 'max:30'],
            'terms' => ['nullable', 'numeric', 'min:0'],
            'remarks' => ['nullable', 'string', 'max:100'],
        ];
    }
}
