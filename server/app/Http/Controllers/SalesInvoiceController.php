<?php

namespace App\Http\Controllers;

use App\Events\EntityChanged;
use App\Http\Controllers\Concerns\DiffsLineItems;
use App\Http\Controllers\Concerns\ResolvesConcurrentUpdate;
use App\Models\AuditTrail;
use App\Models\Customer;
use App\Models\DiscountTag;
use App\Models\DocStatus;
use App\Models\Item;
use App\Models\SalesInvoice;
use App\Models\SalesInvoiceItem;
use App\Models\WarehouseManifestDocument;
use App\Services\SalesCalculationService;
use App\Services\SalesInvoicePdfService;
use App\Services\SalesInvoicePostService;
use App\Services\SalesInvoiceReturnService;
use App\Services\SalesInvoiceUnpostService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class SalesInvoiceController extends Controller
{
    use DiffsLineItems, ResolvesConcurrentUpdate;

    private const ENDPOINT = 'sales-invoices';

    /**
     * Lines of a POSTED invoice still eligible for customer return (invoiced qty
     * minus already-returned minus open-CM reservations) — feeds the SI-scoped
     * credit-memo picker. {@see SalesInvoiceReturnService}.
     */
    public function returnableLines(SalesInvoice $salesInvoice, Request $request): JsonResponse
    {
        if ($salesInvoice->doc_status_name !== 'POSTED') {
            return response()->json(['message' => 'Only POSTED sales invoices can be returned against.'], 422);
        }

        // When editing a credit memo, exclude its own lines from the reservation
        // so what it already returns shows as available again.
        $excludeCm = $request->integer('exclude_cm') ?: null;

        return response()->json(['data' => SalesInvoiceReturnService::returnableLines($salesInvoice, $excludeCm)]);
    }

    public function index(Request $request): JsonResponse
    {
        $query = SalesInvoice::with(['customer:id,name', 'salesman:id,name,code'])
            ->whereNull('scan_tag'); // Exclude TSIX-origin records

        if ($search = $request->input('search')) {
            $query->where(function ($q) use ($search) {
                $q->where('sales_invoices.id', 'ilike', "%{$search}%")
                    ->orWhere('si_number', 'ilike', "%{$search}%")
                    ->orWhereHas('customer', fn ($cq) => $cq->where('name', 'ilike', "%{$search}%"))
                    ->orWhere(fn ($sq) => $sq
                        ->whereNull('customer_id')
                        ->where('sales_invoices.company', 'ilike', "%{$search}%"))
                    ->orWhereHas('salesman', fn ($sq) => $sq->where('name', 'ilike', "%{$search}%"));
            });
        }

        if ($request->filled('doc_status_id')) {
            $query->whereIn('doc_status_id', explode(',', $request->input('doc_status_id')));
        }
        if ($request->filled('pay_status_id')) {
            $query->whereIn('pay_status_id', explode(',', $request->input('pay_status_id')));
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

        $sortableColumns = ['id', 'doc_date', 'si_number', 'si_amount', 'doc_status', 'pay_status'];
        $relationSorts = [
            // sort key => [join table, FK on base table, related col, base-table fallback col]
            'customer' => ['customers', 'customer_id', 'name', 'company'],
        ];

        if ($sortBy === 'doc_status') {
            $query->orderByDocStatusWorkflow($sortDirection);
        } elseif ($sortBy === 'pay_status') {
            $query->orderByPayStatusWorkflow($sortDirection);
        } elseif (isset($relationSorts[$sortBy])) {
            [$table, $foreignKey, $relColumn, $fallbackColumn] = $relationSorts[$sortBy];
            $query->leftJoin($table, "sales_invoices.{$foreignKey}", '=', "{$table}.id")
                ->orderByRaw("COALESCE({$table}.{$relColumn}, sales_invoices.{$fallbackColumn}) {$sortDirection} nulls last")
                ->select('sales_invoices.*');
        } elseif (in_array($sortBy, $sortableColumns)) {
            $query->orderByNullsLast($sortBy, $sortDirection);
        } else {
            $query->orderByNullsLast('id', $sortDirection);
        }

        return response()->json($query->paginate($perPage));
    }

    public function show(int $id): JsonResponse
    {
        $si = SalesInvoice::with(self::detailRelations())->findOrFail($id);

        return response()->json($si);
    }

    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate($this->headerRules());
        $this->validateItems($request);
        $this->validateDiscountCharges($request);
        $validated = $this->applyHeaderDiscountCharge($validated);

        $customer = Customer::findOrFail($validated['customer_id']);

        $validated['company'] = $customer->name;
        $validated['customer_group_id'] = $customer->customer_group_id;
        $validated['terms'] = $validated['terms'] ?? $customer->terms ?? 0;
        $validated['doc_status_id'] = DocStatus::idFor('PENDING');
        $validated['doc_date'] = $validated['doc_date'] ?? now()->toDateString();
        $validated['created_by'] = $request->user()?->id;

        $location = $validated['location'] ?? 'STOCKROOM';
        [$lineData, $lineTotals] = $this->buildLines($request->input('items'), $customer, $location);

        $validated = array_merge($validated, $this->headerTotals($lineTotals, $validated, $request->input('items')));
        $validated['balance'] = $validated['si_amount'];
        $validated['pay_amount'] = 0;

        $si = DB::transaction(function () use ($validated, $lineData) {
            $si = SalesInvoice::create($validated);
            foreach ($lineData as $line) {
                $si->items()->create($line);
            }

            return $si;
        });

        EntityChanged::dispatch(self::ENDPOINT, $si->id, 'created');

        return response()->json($si->load(self::detailRelations()), 201);
    }

    public function createFromWrr(int $wrrDocumentId, Request $request): JsonResponse
    {
        $doc = WarehouseManifestDocument::with(['lineItems.item:id,code,description,short_description'])->findOrFail($wrrDocumentId);

        // Check no SI already exists for this WRR document
        $existing = SalesInvoice::where('os_number', $doc->os_number)
            ->where('doc_status_id', '!=', DocStatus::idFor('CANCELLED'))
            ->whereNull('scan_tag')
            ->first();

        if ($existing) {
            return response()->json([
                'message' => 'A sales invoice already exists for this WRR document.',
                'sales_invoice_id' => $existing->id,
            ], 422);
        }

        $si = DB::transaction(function () use ($doc, $request) {
            $si = SalesInvoice::create([
                'doc_date' => $doc->doc_date ?? now()->toDateString(),
                'delivery_date' => $doc->delivery_date,
                'os_number' => $doc->os_number,
                'os_date' => $doc->os_date,
                'ref_no' => $doc->ref_no,
                'ref_date' => $doc->ref_date,
                'location' => $doc->location ?? 'STOCKROOM',
                'customer_id' => Customer::where('code', $doc->customer_code)->value('id'),
                'company' => $doc->company,
                'customer_group_id' => $doc->customer_group_id,
                'salesman_id' => $doc->salesman_id,
                'vehicle' => $doc->vehicle,
                'vehicle_description' => $doc->vehicle_description,
                'terms' => $doc->terms,
                'remarks' => $doc->remarks,
                'gross_amount' => $doc->gross_amount,
                'discount_code' => $doc->discount_code,
                'percent_discount_1' => $doc->percent_discount_1,
                'percent_discount_2' => $doc->percent_discount_2,
                'percent_discount_3' => $doc->percent_discount_3,
                'percent_discount_4' => $doc->percent_discount_4,
                'percent_discount_5' => $doc->percent_discount_5,
                'additional_discount' => $doc->additional_discount,
                'discount_tag_id' => $doc->discount_tag_id,
                'item_amount' => $doc->item_amount,
                'si_amount' => $doc->si_amount,
                'si_vat' => $doc->si_vat,
                'si_qty' => $doc->si_qty,
                'si_cost' => $doc->si_cost,
                'discount_amount' => $doc->discount_amount,
                'item_discount_amount' => $doc->item_discount_amount,
                'pay_type' => $doc->pay_type,
                'balance' => $doc->si_amount,
                'pay_amount' => 0,
                'doc_status_id' => DocStatus::idFor('PENDING'),
                'van_delivery_doc' => $doc->van_delivery_doc,
                'created_by' => $request->user()?->id,
            ]);

            $lineNumber = 1;
            foreach ($doc->lineItems as $wrrLine) {
                $si->items()->create([
                    'line_number' => $lineNumber++,
                    'item_id' => $wrrLine->item_id,
                    'item_description' => $wrrLine->item_description,
                    'price_level' => $wrrLine->price_level,
                    'qty' => $wrrLine->qty,
                    'uom' => $wrrLine->uom,
                    'conversion' => $wrrLine->conversion,
                    'price' => $wrrLine->price,
                    'amount' => $wrrLine->amount,
                    'gross' => $wrrLine->gross,
                    'vat' => $wrrLine->vat,
                    'discount_1' => $wrrLine->discount_1,
                    'discount_2' => $wrrLine->discount_2,
                    'discount_3' => $wrrLine->discount_3,
                    'discount_4' => $wrrLine->discount_4,
                    'discount_5' => $wrrLine->discount_5,
                    'discount_additional' => $wrrLine->discount_additional,
                    'discount_amount' => $wrrLine->discount_amount,
                    'discount_tag_id' => $wrrLine->discount_tag_id,
                    'net_cost' => $wrrLine->net_cost,
                    'unit_net_cost' => $wrrLine->unit_net_cost,
                    'os_qty' => $wrrLine->os_qty,
                    'os_conversion' => $wrrLine->os_conversion,
                    'scan_qty' => $wrrLine->scan_qty,
                    'scan_conversion' => $wrrLine->scan_conversion,
                    'supplier_id' => $wrrLine->supplier_id,
                    'supplier_cost' => $wrrLine->supplier_cost,
                    'item_type' => $wrrLine->item_type,
                    'taxable' => $wrrLine->taxable,
                    'with_serial' => $wrrLine->with_serial,
                    'with_expiry' => $wrrLine->with_expiry,
                    'location' => $wrrLine->location,
                    'salesman_id' => $wrrLine->salesman_id,
                    'transaction_type' => $wrrLine->transaction_type ?? 'S',
                ]);
            }

            return $si;
        });

        EntityChanged::dispatch(self::ENDPOINT, $si->id, 'created');

        return response()->json($si->load(self::detailRelations()), 201);
    }

    public function update(Request $request, int $id): JsonResponse
    {
        $si = SalesInvoice::findOrFail($id);

        if ($si->doc_status_name !== 'PENDING') {
            return response()->json(['message' => 'Only PENDING sales invoices can be edited.'], 422);
        }

        if ($conflict = $this->detectUpdateConflicts($request, $si, array_keys($this->headerRules(true)))) {
            return $conflict;
        }

        $validated = $request->validate($this->headerRules(true));

        if ($request->has('items')) {
            $this->validateItems($request, true);
        }

        $this->validateDiscountCharges($request, $si);
        $validated = $this->applyHeaderDiscountCharge($validated);

        $validated['updated_by'] = $request->user()?->id;

        DB::transaction(function () use ($si, $validated, $request) {
            if ($request->has('items')) {
                $customer = Customer::findOrFail($validated['customer_id'] ?? $si->customer_id);
                $location = $validated['location'] ?? $si->location ?? 'STOCKROOM';

                [$lineData, $lineTotals, $clientIds] = $this->buildLines($request->input('items'), $customer, $location);

                // Header discounts may be omitted on a header-light update — fall
                // back to the persisted values so totals stay consistent.
                $discountSource = array_merge($si->only([
                    'percent_discount_1', 'percent_discount_2', 'percent_discount_3',
                    'percent_discount_4', 'percent_discount_5', 'additional_discount',
                ]), $validated);

                $validated = array_merge($validated, $this->headerTotals($lineTotals, $discountSource, $request->input('items')));
                $validated['balance'] = $validated['si_amount'] - ($si->pay_amount ?? 0);

                // Diff/upsert lines so the audit trail reflects real edits instead
                // of delete-and-reinsert churn (see DiffsLineItems).
                $this->upsertLines(
                    $si->items(),
                    $lineData,
                    $clientIds,
                    fn ($a) => ($a['item_id'] ?? '').'|'.($a['uom'] ?? '').'|'.($a['transaction_type'] ?? 'S'),
                );
            }

            $si->update($validated);
        });

        EntityChanged::dispatch(self::ENDPOINT, $si->id, 'updated');

        return response()->json($si->fresh()->load(self::detailRelations()));
    }

    public function post(int $id, Request $request): JsonResponse
    {
        $si = SalesInvoice::findOrFail($id);

        try {
            $si = SalesInvoicePostService::post($si, $request->user()?->id);
        } catch (\RuntimeException $e) {
            return response()->json(['message' => $e->getMessage()], 422);
        }

        EntityChanged::dispatch(self::ENDPOINT, $si->id, 'posted');

        return response()->json($si->load(self::detailRelations()));
    }

    public function unpost(int $id, Request $request): JsonResponse
    {
        $request->validate([
            'unposted_reason' => ['required', 'string', 'max:30'],
        ]);

        $si = SalesInvoice::findOrFail($id);

        try {
            $si = SalesInvoiceUnpostService::unpost($si, $request->input('unposted_reason'), $request->user()?->id);
        } catch (\RuntimeException $e) {
            return response()->json(['message' => $e->getMessage()], 422);
        }

        EntityChanged::dispatch(self::ENDPOINT, $si->id, 'unposted');

        return response()->json($si->fresh()->load(self::detailRelations()));
    }

    public function cancel(int $id, Request $request): JsonResponse
    {
        $request->validate([
            'cancelled_reason' => ['required', 'string', 'max:30'],
        ]);

        $si = SalesInvoice::findOrFail($id);

        if ($si->doc_status_name !== 'PENDING') {
            return response()->json(['message' => 'Only PENDING sales invoices can be cancelled. Unpost first if POSTED.'], 422);
        }

        $si->update([
            'doc_status_id' => DocStatus::idFor('CANCELLED'),
            'cancelled_reason' => $request->input('cancelled_reason'),
            'updated_by' => $request->user()?->id,
        ]);

        $si->logAuditAction(
            'cancelled',
            ['doc_status' => 'PENDING'],
            ['doc_status' => 'CANCELLED'],
            ['reason' => $request->input('cancelled_reason')],
        );

        EntityChanged::dispatch(self::ENDPOINT, $si->id, 'cancelled');

        return response()->json($si->fresh()->load(self::detailRelations()));
    }

    public function destroy(int $id): JsonResponse
    {
        $si = SalesInvoice::findOrFail($id);

        if ($si->doc_status_name !== 'PENDING') {
            return response()->json(['message' => 'Only PENDING sales invoices can be deleted.'], 422);
        }

        $si->delete();

        EntityChanged::dispatch(self::ENDPOINT, $id, 'deleted');

        return response()->json(null, 204);
    }

    /**
     * Render the sales-invoice PDF. The official invoice prints only once posted;
     * a posted invoice reprints freely (logged as 'reprinted'). Dev can preview
     * any state. The placeholder layout lives in {@see SalesInvoicePdfService}.
     */
    public function print(int $id, Request $request): Response|JsonResponse
    {
        $si = SalesInvoice::findOrFail($id);
        $status = $si->doc_status_name;
        $isDev = app()->environment('local', 'development');

        if ($status === 'POSTED') {
            $action = $si->lastAuditedAt('printed') ? 'reprinted' : 'printed';
            $si->logAuditAction($action);
            EntityChanged::dispatch(self::ENDPOINT, $si->id, 'updated');

            return self::pdfResponse(SalesInvoicePdfService::generate($si), $si->si_number ?? $si->id);
        }

        if ($isDev) {
            return self::pdfResponse(SalesInvoicePdfService::generate($si), $si->si_number ?? $si->id);
        }

        return response()->json(['message' => 'Only posted sales invoices can be printed.'], 422);
    }

    private static function pdfResponse(string $content, int|string $id): Response
    {
        return response($content, 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => "inline; filename=\"SI-{$id}.pdf\"",
        ]);
    }

    /**
     * Relations + column selections returned by detail-shaped responses
     * (show, store, update, post, cancel, unpost). Item columns stay in sync
     * with the fields consumed by LineItemTable / DocumentTotals on the client.
     */
    public static function detailRelations(): array
    {
        return [
            'customer',
            'salesman',
            'items.item:id,code,description,short_description,'
                .'piece_barcode,case_barcode,case_conversion,whole_barcode,whole_conversion',
            'orderSlip:id,os_date,doc_status_id',
        ];
    }

    /**
     * Audit history for a sales invoice — creator + timestamps + full event trail
     * (header + line-item adds/updates/deletes), fetched lazily by the detail page.
     */
    public function auditTrails(int $id): JsonResponse
    {
        $si = SalesInvoice::findOrFail($id);
        $si->load('creator:id,name,code');

        $columns = ['id', 'user_id', 'action', 'old_values', 'new_values', 'metadata', 'created_at', 'auditable_type', 'auditable_id'];

        $parentEvents = $si->auditTrails()
            ->with('user:id,name')
            ->get($columns);

        // Line-item audits live on the SalesInvoiceItem morph. Match surviving
        // lines by auditable_id (an `updated` event snapshots only the changed
        // columns, not the unchanged sales_invoice_id, so a JSON lookup alone
        // misses edits) and deleted lines by the JSON sales_invoice_id that the
        // created/deleted snapshots carry.
        $itemIds = $si->items()->pluck('id');

        $itemEvents = AuditTrail::query()
            ->with('user:id,name')
            ->where('auditable_type', (new SalesInvoiceItem)->getMorphClass())
            ->where(function ($q) use ($id, $itemIds) {
                $q->whereIn('auditable_id', $itemIds)
                    ->orWhereRaw("(new_values->>'sales_invoice_id')::int = ?", [$id])
                    ->orWhereRaw("(old_values->>'sales_invoice_id')::int = ?", [$id]);
            })
            ->get($columns);

        $events = $parentEvents->concat($itemEvents)
            ->sortByDesc(fn ($e) => [$e->created_at->getTimestamp(), $e->id])
            ->values();

        return response()->json([
            'creator' => $si->creator,
            'created_at' => $si->created_at,
            'updated_at' => $si->updated_at,
            'events' => $events,
        ]);
    }

    /**
     * Build persistable line rows + per-line calc totals + client ids from an
     * incoming items payload. Shared by store() and update().
     *
     * @return array{0: array<int, array<string, mixed>>, 1: array<int, array<string, float>>, 2: array<int, int|null>}
     */
    private function buildLines(array $items, Customer $customer, string $location): array
    {
        $rows = [];
        $totals = [];
        $clientIds = [];

        foreach ($items as $index => $lineInput) {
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

            $totals[] = $calc;

            $rows[] = [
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
                'discount_1' => $d1,
                'discount_2' => $d2,
                'discount_3' => $d3,
                'discount_4' => $d4,
                'discount_5' => $d5,
                'discount_additional' => $dA,
                'discount_amount' => $calc['disc_amount'],
                'discount_tag_id' => DiscountTag::idForCharge($lineInput['discount_charge'] ?? null),
                'net_cost' => $item->cost_net ?? 0,
                'unit_net_cost' => $item->cost_net ?? 0,
                'supplier_id' => $item->supplier_id,
                'supplier_cost' => $item->supplier_cost ?? 0,
                'item_type' => $item->type,
                'taxable' => $item->taxable,
                'with_serial' => $item->with_serial,
                'with_expiry' => $item->with_expiry,
                'location' => $location,
                'transaction_type' => $lineInput['transaction_type'] ?? 'S',
            ];
            $clientIds[] = $lineInput['id'] ?? null;
        }

        return [$rows, $totals, $clientIds];
    }

    /**
     * Recalculate header totals from per-line calc results + header discounts.
     *
     * @param  array<int, array<string, float>>  $lineTotals
     * @param  array<string, mixed>  $discounts  source of percent_discount_* / additional_discount
     * @param  array<int, array<string, mixed>>  $items  raw payload (for qty sum)
     * @return array<string, mixed>
     */
    private function headerTotals(array $lineTotals, array $discounts, array $items): array
    {
        $headerCalc = SalesCalculationService::calculateHeaderTotals(
            $lineTotals,
            (float) ($discounts['percent_discount_1'] ?? 0),
            (float) ($discounts['percent_discount_2'] ?? 0),
            (float) ($discounts['percent_discount_3'] ?? 0),
            (float) ($discounts['percent_discount_4'] ?? 0),
            (float) ($discounts['percent_discount_5'] ?? 0),
            (float) ($discounts['additional_discount'] ?? 0),
        );

        return [
            'gross_amount' => $headerCalc['gross_amount'],
            'item_amount' => $headerCalc['item_amount'],
            'discount_amount' => $headerCalc['discount_amount'],
            'item_discount_amount' => array_sum(array_column($lineTotals, 'disc_amount')),
            'si_amount' => $headerCalc['final_amount'],
            'si_vat' => $headerCalc['vat'],
            'si_qty' => array_sum(array_column($items, 'qty')),
        ];
    }

    private function validateItems(Request $request, bool $isUpdate = false): void
    {
        $request->validate([
            'items' => ['required', 'array', 'min:1'],
            'items.*.id' => [$isUpdate ? 'nullable' : 'prohibited', 'integer'],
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
            'items.*.discount_charge' => ['nullable', 'string', 'in:INHOUSE,SUPPLIER'],
            'items.*.transaction_type' => ['nullable', 'string', 'in:S,D,R'],
        ]);
    }

    /**
     * Legacy required a charge-to tag as soon as a discount was applied — the
     * TSM entry screens raised "Please select Discount Tag" (line) and
     * "Select Discount Tag!" (header). Enforced here rather than as a rule
     * string because `required_if` cannot express "when the discount total is
     * greater than zero", and the line case needs per-index errors.
     *
     * On update, an omitted header discount falls back to the persisted value
     * so a header-light PATCH cannot slip past the requirement.
     */
    private function validateDiscountCharges(Request $request, ?SalesInvoice $si = null): void
    {
        $errors = [];

        $headerDiscount = 0.0;
        foreach (['percent_discount_1', 'percent_discount_2', 'percent_discount_3',
            'percent_discount_4', 'percent_discount_5', 'additional_discount'] as $key) {
            $headerDiscount += (float) ($request->has($key) ? $request->input($key) : ($si->{$key} ?? 0));
        }

        $headerCharge = $request->has('discount_charge')
            ? $request->input('discount_charge')
            : ($si !== null ? DiscountTag::chargeFor($si->discount_tag_id) : null);

        if ($headerDiscount > 0 && blank($headerCharge)) {
            $errors['discount_charge'] = ['Select Discount Tag!'];
        }

        foreach ((array) $request->input('items', []) as $index => $line) {
            $lineDiscount = 0.0;
            foreach (['discount_1', 'discount_2', 'discount_3', 'discount_4',
                'discount_5', 'discount_additional'] as $key) {
                $lineDiscount += (float) ($line[$key] ?? 0);
            }

            if ($lineDiscount > 0 && blank($line['discount_charge'] ?? null)) {
                $errors["items.{$index}.discount_charge"] = ['Please select Discount Tag'];
            }
        }

        if ($errors !== []) {
            throw ValidationException::withMessages($errors);
        }
    }

    /**
     * Translate the header charge-to label into its FK, leaving the label out
     * of the persisted payload. Absent key means "not supplied" — the existing
     * tag is preserved rather than cleared.
     */
    private function applyHeaderDiscountCharge(array $validated): array
    {
        if (array_key_exists('discount_charge', $validated)) {
            $validated['discount_tag_id'] = DiscountTag::idForCharge($validated['discount_charge']);
            unset($validated['discount_charge']);
        }

        return $validated;
    }

    private function headerRules(bool $isUpdate = false): array
    {
        return [
            'doc_date' => [$isUpdate ? 'sometimes' : 'required', 'date'],
            'delivery_date' => ['nullable', 'date'],
            'ref_no' => ['nullable', 'string', 'max:255'],
            'ref_date' => ['nullable', 'date'],
            'location' => ['nullable', 'in:STOCKROOM,SELLING AREA'],
            'customer_id' => [$isUpdate ? 'sometimes' : 'required', 'exists:customers,id'],
            'salesman_id' => [$isUpdate ? 'sometimes' : 'required', 'integer', 'exists:salesmen,id'],
            'vehicle' => ['nullable', 'string', 'max:15'],
            'vehicle_description' => ['nullable', 'string', 'max:30'],
            'terms' => ['nullable', 'numeric', 'min:0'],
            'remarks' => ['nullable', 'string', 'max:100'],
            'percent_discount_1' => ['nullable', 'numeric'],
            'percent_discount_2' => ['nullable', 'numeric'],
            'percent_discount_3' => ['nullable', 'numeric'],
            'percent_discount_4' => ['nullable', 'numeric'],
            'percent_discount_5' => ['nullable', 'numeric'],
            'additional_discount' => ['nullable', 'numeric'],
            'discount_charge' => ['nullable', 'string', 'in:INHOUSE,SUPPLIER'],
        ];
    }
}
