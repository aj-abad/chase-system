<?php

namespace App\Http\Controllers;

use App\Events\EntityChanged;
use App\Http\Controllers\Concerns\DiffsLineItems;
use App\Http\Controllers\Concerns\ResolvesConcurrentUpdate;
use App\Models\AuditTrail;
use App\Models\Customer;
use App\Models\DocStatus;
use App\Models\Item;
use App\Models\PayStatus;
use App\Models\ServicingOrder;
use App\Models\ServicingOrderLine;
use App\Models\Supplier;
use App\Services\SalesCalculationService;
use App\Services\ServicingOrderCompleteService;
use App\Services\ServicingOrderPdfService;
use App\Services\ServicingPicklistPdfService;
use App\Services\SupplierItemGuard;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use RuntimeException;

class ServicingOrderController extends Controller
{
    use DiffsLineItems;
    use ResolvesConcurrentUpdate;

    /**
     * Statuses a scan-source servicing order can be scanned in. A servicing
     * order is only scannable while it is being physically counted — the
     * picker builds it from nothing, so scanning ends at the SCAN_STAGED →
     * COMPLETING handoff. Mirrors PicklistController::SCANNABLE_STATUSES.
     */
    private const SCANNABLE_STATUSES = ['SCAN_STAGED'];

    /**
     * Legacy "Document Type" prompt. DEBIT MEMO bills the supplier for the
     * serviced goods; RETURN ONLY moves them back with no billing — the
     * distinction the claim reports read.
     */
    private const DOC_TYPES = ['DEBIT MEMO', 'RETURN ONLY'];

    /**
     * Statuses a servicing order can still be deleted in. Deletion is for
     * abandoned drafts; once the document has been released to the floor it is
     * cancelled (which keeps the record), never removed.
     */
    private const DELETABLE_STATUSES = ['SCAN_STAGED', 'COMPLETING', 'LOADING'];

    /**
     * GET /api/servicing-orders
     *
     * Filters: source, doc_status_id, pay_status_id, supplier_id, customer_id,
     *          company (substring), date_from, date_to, doc_no, scannable.
     */
    public function index(Request $request): JsonResponse
    {
        $query = ServicingOrder::with([
            'supplier:id,name,code',
            'customer:id,name,code',
        ]);

        if ($source = $request->input('source')) {
            $query->whereIn('source', explode(',', $source));
        }

        // Scan-picker filter: in-progress scan sessions the /scan endpoint will
        // accept (scan-source orders still being counted). Parallels
        // Picklist::index's `scannable` branch.
        if ($request->boolean('scannable')) {
            $query->where(fn ($q) => $q
                ->where(fn ($scan) => $scan->where('source', 'scan')->withStatus('SCAN_STAGED'))
                ->orWhere(fn ($formal) => $formal->where('source', 'formal')->withStatus('LOADING')->whereHas('lines')));
        }

        if ($search = $request->input('search')) {
            $query->where(function ($q) use ($search) {
                $q->where('servicing_orders.id', 'like', "%{$search}%")
                    ->orWhere('id', 'like', "%{$search}%")
                    ->orWhere('company', 'like', "%{$search}%")
                    ->orWhere('supplier_hint', 'like', "%{$search}%")
                    ->orWhere('customer_name', 'like', "%{$search}%");
            });
        }

        if ($request->filled('doc_status_id')) {
            $query->whereIn('doc_status_id', explode(',', $request->input('doc_status_id')));
        }
        if ($request->filled('pay_status_id')) {
            $query->whereIn('pay_status_id', explode(',', $request->input('pay_status_id')));
        }
        if ($request->filled('supplier_id')) {
            $query->whereIn('supplier_id', explode(',', $request->input('supplier_id')));
        }
        if ($request->filled('customer_id')) {
            $query->whereIn('customer_id', explode(',', $request->input('customer_id')));
        }
        if ($company = $request->input('company')) {
            $query->where('company', 'like', "%{$company}%");
        }
        if ($from = $request->input('date_from')) {
            $query->where('dm_date', '>=', $from);
        }
        if ($to = $request->input('date_to')) {
            $query->where('dm_date', '<=', $to);
        }
        if ($docNo = $request->input('doc_no')) {
            $query->where('id', $docNo);
        }

        $perPage = (int) $request->input('per_page', 100);
        $sortBy = $request->input('sort_by', 'id');
        $sortDirection = in_array($request->input('sort_direction'), ['asc', 'desc'], true)
            ? $request->input('sort_direction')
            : 'desc';

        $sortable = ['id', 'dm_date', 'id', 'customer_name', 'supplier_hint', 'company', 'dm_amount', 'completed_at'];
        if (! in_array($sortBy, $sortable, true)) {
            $sortBy = 'id';
        }

        $query->orderBy($sortBy, $sortDirection);

        return response()->json($query->paginate($perPage));
    }

    /**
     * GET /api/servicing-orders/{id}
     */
    public function show(ServicingOrder $servicingOrder): JsonResponse
    {
        $servicingOrder->load(self::detailRelations());

        return response()->json(self::showPayload($servicingOrder));
    }

    /**
     * Detail-shaped response: the order (+ relations) plus the consignment
     * money summary (supplier_owes = gross, company_keeps = service charge).
     */
    private static function showPayload(ServicingOrder $order): array
    {
        $svcTotal = (float) $order->lines->sum('service_amount');
        $grossAmount = (float) ($order->gross_amount ?? 0);

        return [
            'order' => $order,
            'summary' => [
                'gross_amount' => $grossAmount,
                'total_service_charge' => $svcTotal,
                'dm_amount' => (float) ($order->dm_amount ?? 0),
                'dm_vat' => (float) ($order->dm_vat ?? 0),
                'supplier_owes' => $grossAmount,
                'company_keeps' => $svcTotal,
            ],
        ];
    }

    /**
     * Create a formal-source servicing order (consignment sale). Scan-source
     * rows are only ever created by the ETL; this is the formal-origination
     * path — enters directly at LOADING with prices + service charges set.
     */
    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate($this->headerRules());
        $request->validate($this->lineRules());

        if ($validated['supplier_code'] === $validated['customer_code']) {
            return response()->json(['message' => 'Supplier and customer cannot be the same.'], 422);
        }

        $supplier = Supplier::where('code', $validated['supplier_code'])->firstOrFail();
        $customer = Customer::where('code', $validated['customer_code'])->firstOrFail();
        SupplierItemGuard::validate($request->input('lines'), $supplier->id, 'lines', 'item_code');

        $order = DB::transaction(function () use ($validated, $request, $supplier, $customer) {
            $order = ServicingOrder::create([
                'source' => 'formal',
                'scan_tag' => false,
                'dm_date' => $validated['dm_date'],
                'doc_type' => $validated['doc_type'] ?? self::DOC_TYPES[0],
                'doc_status_id' => DocStatus::idFor('LOADING'),
                'pay_status_id' => PayStatus::idFor('UNCLAIMED'),
                'location' => $validated['location'] ?? 'STOCKROOM',
                'picker' => $validated['picker'] ?? null,
                'supplier_id' => $supplier->id,
                'supplier_name' => $supplier->name,
                'customer_id' => $customer->id,
                'customer_name' => $customer->name,
                'price_level' => $validated['price_level'] ?? null,
                'ref_no' => $validated['ref_no'] ?? null,
                'remarks' => $validated['remarks'] ?? null,
                'discount_code' => $validated['discount_code'] ?? null,
                'percent_discount_1' => (float) ($validated['pdisc1'] ?? 0),
                'percent_discount_2' => (float) ($validated['pdisc2'] ?? 0),
                'percent_discount_3' => (float) ($validated['pdisc3'] ?? 0),
                'percent_discount_4' => (float) ($validated['pdisc4'] ?? 0),
                'percent_discount_5' => (float) ($validated['pdisc5'] ?? 0),
                'additional_discount' => (float) ($validated['additional_disc'] ?? 0),
                'created_by' => $request->user()?->id,
            ]);

            foreach ($request->input('lines') as $index => $lineInput) {
                $order->lines()->create($this->lineAttributes($lineInput, $index, $supplier->id));
            }

            $this->recomputeTotals($order, $validated);

            return $order;
        });

        EntityChanged::dispatch('servicing-orders', $order->id, 'created');

        return response()->json(self::showPayload($order->load(self::detailRelations())), 201);
    }

    /**
     * Edit a servicing order — only while LOADING (formal, or a completed
     * scan row). Diffs line items so the audit trail reflects real changes.
     */
    public function update(Request $request, ServicingOrder $servicingOrder): JsonResponse
    {
        if ($servicingOrder->doc_status_name !== 'LOADING') {
            return response()->json(['message' => 'Only LOADING servicing orders can be edited.'], 422);
        }

        // Guard the editable header fields. Lines ride the `lines` key and are
        // always sent as a full set (full-replace), so they aren't field-merged
        // here; ['lines'] keeps the relation wired for the trait's line check,
        // which only fires on an `items` key this module never sends.
        if ($conflict = $this->detectUpdateConflicts($request, $servicingOrder, array_keys($this->headerRules(true)), ['lines'])) {
            return $conflict;
        }

        $validated = $request->validate($this->headerRules(true));
        if ($request->has('lines')) {
            $request->validate($this->lineRules());
        }

        $supplierId = $servicingOrder->supplier_id;
        if (! empty($validated['supplier_code'])) {
            $supplierId = Supplier::where('code', $validated['supplier_code'])->value('id') ?? $supplierId;
        }

        DB::transaction(function () use ($servicingOrder, $validated, $request, $supplierId) {
            $lines = $request->input('lines', $servicingOrder->lines->map(fn ($line) => ['item_code' => $line->item?->code])->all());
            SupplierItemGuard::validate($lines, $supplierId, 'lines', 'item_code');
            $headerUpdate = ['updated_by' => $request->user()?->id];
            if (array_key_exists('supplier_code', $validated)) {
                $headerUpdate['supplier_id'] = $supplierId;
                $headerUpdate['supplier_name'] = Supplier::find($supplierId)?->name;
            }
            if (array_key_exists('customer_code', $validated)) {
                $customer = Customer::where('code', $validated['customer_code'])->firstOrFail();
                $headerUpdate['customer_id'] = $customer->id;
                $headerUpdate['customer_name'] = $customer->name;
            }
            foreach (['dm_date', 'location', 'doc_type', 'price_level', 'ref_no', 'remarks', 'picker', 'discount_code'] as $f) {
                if (array_key_exists($f, $validated)) {
                    $headerUpdate[$f] = $validated[$f];
                }
            }
            foreach (['pdisc1' => 'percent_discount_1', 'pdisc2' => 'percent_discount_2', 'pdisc3' => 'percent_discount_3', 'pdisc4' => 'percent_discount_4', 'pdisc5' => 'percent_discount_5', 'additional_disc' => 'additional_discount'] as $in => $col) {
                if (array_key_exists($in, $validated)) {
                    $headerUpdate[$col] = (float) $validated[$in];
                }
            }
            $servicingOrder->update($headerUpdate);

            if ($request->has('lines')) {
                $rows = [];
                $clientIds = [];
                foreach ($request->input('lines') as $index => $lineInput) {
                    $rows[] = $this->lineAttributes($lineInput, $index, $supplierId);
                    $clientIds[] = $lineInput['id'] ?? null;
                }
                $this->upsertLines(
                    $servicingOrder->lines(),
                    $rows,
                    $clientIds,
                    fn (array $attrs) => ($attrs['item_id'] ?? 'null').'|'.($attrs['uom'] ?? ''),
                );
            }

            $this->recomputeTotals($servicingOrder->fresh(), $validated);
        });

        return response()->json(self::showPayload($servicingOrder->fresh()->load(self::detailRelations())));
    }

    /**
     * POST /api/servicing-orders/scan-session
     *
     * Open an empty scan-source servicing order for a picker to count into.
     * Customer, supplier, and prices are intentionally NOT set here — those are
     * the office's job at /complete. Only a supplier hint is captured so the
     * office knows whose consigned goods these are. Enters at SCAN_STAGED.
     */
    public function scanSession(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'dm_date' => ['nullable', 'date'],
            'location' => ['nullable', 'string', 'max:20'],
            'supplier_hint' => ['nullable', 'string', 'max:50'],
            'remarks' => ['nullable', 'string', 'max:100'],
        ]);

        $order = ServicingOrder::create([
            'source' => 'scan',
            'scan_tag' => true,
            'doc_type' => 'DEBIT MEMO',
            'doc_status_id' => DocStatus::idFor('SCAN_STAGED'),
            'pay_status_id' => null,
            'dm_date' => $validated['dm_date'] ?? now()->toDateString(),
            'location' => $validated['location'] ?? 'STOCKROOM',
            'supplier_hint' => $validated['supplier_hint'] ?? null,
            'remarks' => $validated['remarks'] ?? null,
            'scan_qty' => 0,
            'created_by' => $request->user()?->id,
        ]);

        $order->logAuditAction('scan_session_opened', [], ['doc_status' => 'SCAN_STAGED']);

        EntityChanged::dispatch('servicing-orders', $order->id, 'created');

        return response()->json(self::showPayload($order->load(self::detailRelations())), 201);
    }

    /**
     * POST /api/servicing-orders/{id}/scan
     *
     * Append a barcode to an open scan session. Unlike the picklist scan (which
     * scans against a pre-built line set and rejects unknown items), a servicing
     * scan document has no upstream source of lines, so the FIRST scan of an
     * item+UOM CREATES the line (scan-to-create); subsequent scans increment it.
     * Response shape matches PicklistController::scan() so the client's
     * useScanSession engine and the /scan/[type]/[id] page work unchanged.
     */
    public function scan(Request $request, ServicingOrder $servicingOrder): JsonResponse
    {
        $request->validate([
            'barcode' => ['required', 'string'],
            'qty' => ['nullable', 'numeric', 'gt:0'],
        ]);

        if ($servicingOrder->source === 'formal' && $servicingOrder->doc_status_name === 'LOADING') {
            return $this->scanFormal($request, $servicingOrder);
        }

        if ($servicingOrder->source !== 'scan'
            || ! in_array($servicingOrder->doc_status_name, self::SCANNABLE_STATUSES, true)) {
            return response()->json(['message' => 'Only SCAN_STAGED scan-source servicing orders can be scanned.'], 422);
        }

        $barcode = $request->input('barcode');
        $item = Item::where('piece_barcode', $barcode)
            ->orWhere('case_barcode', $barcode)
            ->orWhere('whole_barcode', $barcode)
            ->first();

        if (! $item) {
            return response()->json(['message' => 'No item found for barcode.'], 404);
        }

        // UOM from which barcode matched — piece first, then case, then whole
        // (mirrors PicklistController::scan()).
        if ($item->piece_barcode === $barcode) {
            $uom = 'PC';
            $conv = 1.0;
        } elseif ($item->case_barcode === $barcode) {
            $uom = 'CS';
            $conv = (float) ($item->case_conversion ?? 0);
        } else {
            $uom = 'WH';
            $conv = (float) ($item->whole_conversion ?? 0);
        }

        if ($conv <= 0) {
            return response()->json([
                'message' => "Item '{$item->description}' has no {$uom} conversion configured.",
            ], 422);
        }

        $scanQty = (float) $request->input('qty', 1);

        $line = DB::transaction(function () use ($servicingOrder, $item, $uom, $conv, $scanQty, $request) {
            $next = ServicingOrderLine::where('servicing_order_id', $servicingOrder->id)->count() + 1;

            $line = ServicingOrderLine::firstOrCreate(
                ['servicing_order_id' => $servicingOrder->id, 'item_id' => $item->id, 'uom' => $uom],
                [
                    'item_description' => $item->short_description ?: $item->description,
                    'conversion' => $conv,
                    'qty' => 0,
                    'scanned_qty' => 0,
                    'return_type' => 'GOOD',
                    'scan_smancode' => $request->user()?->code,
                    'line_number' => $next,
                    'sort_order' => $next,
                ],
            );

            // scanned_qty is the physical count; qty tracks it until /complete
            // treats the scanned quantity as the sold quantity.
            $line->increment('scanned_qty', $scanQty);
            $line->update(['qty' => $line->scanned_qty]);

            $this->syncScanQty($servicingOrder);

            return $line->fresh();
        });

        EntityChanged::dispatch('servicing-orders', $servicingOrder->id, 'scanned');

        return response()->json([
            'scan_item' => [
                'id' => $line->id,
                'item_id' => $line->item_id,
                'item_description' => $line->item_description,
                'uom' => $line->uom,
                'scanned_qty' => $line->scanned_qty,
                // No pre-order target on a scan-built doc — mirror scanned so the
                // client's progress/over-scan logic treats every scan as complete.
                'ordered_qty' => $line->scanned_qty,
            ],
            'warning' => null,
        ]);
    }

    /** Count a prepared servicing order without adding or repricing its lines. */
    private function scanFormal(Request $request, ServicingOrder $order): JsonResponse
    {
        $barcode = $request->input('barcode');
        $item = Item::where('piece_barcode', $barcode)->orWhere('case_barcode', $barcode)->orWhere('whole_barcode', $barcode)->first();
        abort_unless($item, 404, 'No item found for barcode.');
        $uom = $item->piece_barcode === $barcode ? 'PC' : ($item->case_barcode === $barcode ? 'CS' : 'WH');
        $line = DB::transaction(function () use ($order, $item, $uom, $request) {
            $order = ServicingOrder::lockForUpdate()->findOrFail($order->id);
            abort_unless($order->source === 'formal' && $order->doc_status_name === 'LOADING', 422, 'Only LOADING formal servicing orders can be scanned.');
            $line = $order->lines()->where('item_id', $item->id)->where('uom', $uom)->lockForUpdate()->first();
            abort_unless($line, 422, 'This item and unit are not on the servicing order.');
            $line->update(['scanned_qty' => (float) $line->scanned_qty + (float) $request->input('qty', 1)]);

            return $line;
        });
        EntityChanged::dispatch('servicing-orders', $order->id, 'scanned');

        return response()->json([
            'scan_item' => ['id' => $line->id, 'item_id' => $line->item_id, 'item_description' => $line->item_description, 'uom' => $line->uom, 'ordered_qty' => (float) $line->qty, 'scanned_qty' => (float) $line->scanned_qty],
            'warning' => (float) $line->scanned_qty > (float) $line->qty ? 'Scanned quantity exceeds the servicing quantity.' : null,
        ]);
    }

    public function clearMisscans(Request $request, ServicingOrder $servicingOrder): JsonResponse
    {
        DB::transaction(function () use ($servicingOrder) {
            $order = ServicingOrder::lockForUpdate()->findOrFail($servicingOrder->id);
            abort_unless($order->source === 'formal' && $order->doc_status_name === 'LOADING', 422, 'Only LOADING formal servicing orders can be corrected.');
            foreach ($order->lines()->whereColumn('scanned_qty', '>', 'qty')->get() as $line) {
                $line->update(['scanned_qty' => $line->qty]);
            }
            $order->logAuditAction('misscans_cleared');
        });
        EntityChanged::dispatch('servicing-orders', $servicingOrder->id, 'updated');

        return response()->json(self::showPayload($servicingOrder->fresh()->load(self::detailRelations())));
    }

    /**
     * POST /api/servicing-orders/{id}/finish-scan
     *
     * Picker → office handoff: SCAN_STAGED → COMPLETING. The count is done;
     * pricing + customer + service charges are the office's job at /complete.
     * Gives COMPLETING a real meaning (it was reserved but unused).
     */
    public function finishScan(Request $request, ServicingOrder $servicingOrder): JsonResponse
    {
        if ($servicingOrder->source !== 'scan' || $servicingOrder->doc_status_name !== 'SCAN_STAGED') {
            return response()->json(['message' => 'Only SCAN_STAGED scan-source servicing orders can be finished.'], 422);
        }

        if ((float) $servicingOrder->scan_qty <= 0) {
            return response()->json(['message' => 'Nothing has been scanned yet.'], 422);
        }

        $servicingOrder->update([
            'doc_status_id' => DocStatus::idFor('COMPLETING'),
            'updated_by' => $request->user()?->id,
        ]);

        $servicingOrder->logAuditAction('scan_finished', ['doc_status' => 'SCAN_STAGED'], ['doc_status' => 'COMPLETING']);

        EntityChanged::dispatch('servicing-orders', $servicingOrder->id, 'updated');

        return response()->json(self::showPayload($servicingOrder->fresh()->load(self::detailRelations())));
    }

    /**
     * Mirror the header's scanned total onto scan_qty — the independent header
     * counter the legacy TDMS1 kept (separate from DMQTY = Σ line.qty).
     * Recomputed from the lines, mirroring PicklistController::syncSiQty().
     */
    private function syncScanQty(ServicingOrder $order): void
    {
        $order->update([
            'scan_qty' => ServicingOrderLine::where('servicing_order_id', $order->id)->sum('scanned_qty'),
        ]);
    }

    /**
     * POST /api/servicing-orders/{id}/complete
     *
     * Scan-source only. Promotes a COMPLETING row into LOADING by filling
     * in customer, supplier, prices, and per-line service charges.
     */
    public function complete(Request $request, ServicingOrder $servicingOrder): JsonResponse
    {
        $payload = $request->validate([
            'customer_code' => ['required', 'string', 'max:15'],
            'supplier_code' => ['required', 'string', 'max:15'],
            'price_level' => ['nullable', 'integer'],
            'discount_code' => ['nullable', 'integer'],
            'pdisc1' => ['nullable', 'numeric', 'min:0', 'max:100'],
            'pdisc2' => ['nullable', 'numeric', 'min:0', 'max:100'],
            'pdisc3' => ['nullable', 'numeric', 'min:0', 'max:100'],
            'pdisc4' => ['nullable', 'numeric', 'min:0', 'max:100'],
            'pdisc5' => ['nullable', 'numeric', 'min:0', 'max:100'],
            'additional_disc' => ['nullable', 'numeric', 'min:0'],
            'remarks' => ['nullable', 'string', 'max:100'],
            'lines' => ['required', 'array', 'min:1'],
            'lines.*.id' => ['required', 'integer'],
            'lines.*.price' => ['required', 'numeric', 'min:0'],
            ...self::serviceChargeRules(),
            ...self::lineDiscountRules(),
        ]);

        if ($payload['supplier_code'] === $payload['customer_code']) {
            return response()->json(['message' => 'Supplier and customer cannot be the same.'], 422);
        }

        // A chosen service mode needs its rate: percentage mode needs a
        // percentage, and both flat modes (2 = per line, 3 = per unit) need the
        // amount. Without this a mode is picked and silently charges nothing.
        foreach ($payload['lines'] as $i => $line) {
            $code = (int) $line['svc_code'];

            if ($code === SalesCalculationService::SERVICE_PERCENTAGE && (float) ($line['svc_percentage'] ?? 0) <= 0) {
                return response()->json([
                    'message' => "lines.{$i}.svc_percentage is required and must be > 0 when svc_code=1.",
                ], 422);
            }

            if (in_array($code, [SalesCalculationService::SERVICE_AMOUNT, SalesCalculationService::SERVICE_AMOUNT_PER_QTY], true)
                && (float) ($line['svc_flat_amount'] ?? 0) <= 0) {
                return response()->json([
                    'message' => "lines.{$i}.svc_flat_amount is required and must be > 0 when svc_code={$code}.",
                ], 422);
            }
        }

        try {
            $order = ServicingOrderCompleteService::complete(
                $servicingOrder,
                $payload,
                $request->user()?->id,
            );
        } catch (RuntimeException $e) {
            return response()->json(['message' => $e->getMessage()], 422);
        }

        $order->logAuditAction('completed', ['doc_status' => 'COMPLETING'], ['doc_status' => 'LOADING']);

        EntityChanged::dispatch('servicing-orders', $order->id, 'completed');

        return response()->json(self::showPayload($order->load(self::detailRelations())));
    }

    /**
     * POST /api/servicing-orders/{id}/release
     */
    public function release(Request $request, ServicingOrder $servicingOrder): JsonResponse
    {
        if ($servicingOrder->doc_status_name !== 'LOADING') {
            return response()->json(['message' => 'Only LOADING servicing orders can be released.'], 422);
        }

        $servicingOrder->update([
            'doc_status_id' => DocStatus::idFor('RELEASED'),
            'updated_by' => $request->user()?->id,
        ]);

        $servicingOrder->logAuditAction('released', ['doc_status' => 'LOADING'], ['doc_status' => 'RELEASED']);

        EntityChanged::dispatch('servicing-orders', $servicingOrder->id, 'released');

        return response()->json($servicingOrder->fresh()->load(['lines', 'customer', 'supplier']));
    }

    /**
     * POST /api/servicing-orders/{id}/post
     */
    public function post(Request $request, ServicingOrder $servicingOrder): JsonResponse
    {
        if ($servicingOrder->doc_status_name !== 'RELEASED') {
            return response()->json(['message' => 'Only RELEASED servicing orders can be posted.'], 422);
        }

        $servicingOrder->update([
            'doc_status_id' => DocStatus::idFor('POSTED'),
            'posted_at' => now(),
            'posted_by' => $request->user()?->id,
            'updated_by' => $request->user()?->id,
        ]);

        $servicingOrder->logAuditAction('posted', ['doc_status' => 'RELEASED'], ['doc_status' => 'POSTED']);

        EntityChanged::dispatch('servicing-orders', $servicingOrder->id, 'posted');

        return response()->json($servicingOrder->fresh()->load(['lines', 'customer', 'supplier']));
    }

    /**
     * POST /api/servicing-orders/{id}/unpost
     *
     * Reverses the post back to RELEASED. Servicing posting is a status-only
     * finalize — it writes no stock and no ledger row (the goods moved when the
     * order was released) — so the reversal is symmetrical and needs no service.
     *
     * Blocked once the supplier has claimed the document: a claimed servicing
     * order has been billed, and reopening it behind the claim would let the
     * amounts drift away from what the supplier was invoiced. Unclaim first.
     */
    public function unpost(Request $request, ServicingOrder $servicingOrder): JsonResponse
    {
        $request->validate(['unposted_reason' => ['required', 'string', 'max:30']]);

        if ($servicingOrder->doc_status_name !== 'POSTED') {
            return response()->json(['message' => 'Only POSTED servicing orders can be unposted.'], 422);
        }

        if ($servicingOrder->pay_status_name === 'CLAIMED') {
            return response()->json(['message' => 'A CLAIMED servicing order cannot be unposted. Unclaim it first.'], 422);
        }

        DB::transaction(function () use ($servicingOrder, $request) {
            $servicingOrder->update([
                'doc_status_id' => DocStatus::idFor('RELEASED'),
                'posted_at' => null,
                'posted_by' => null,
                'updated_by' => $request->user()?->id,
            ]);

            $servicingOrder->logAuditAction(
                'unposted',
                ['doc_status' => 'POSTED'],
                ['doc_status' => 'RELEASED'],
                ['reason' => $request->input('unposted_reason')],
            );
        });

        EntityChanged::dispatch('servicing-orders', $servicingOrder->id, 'unposted');

        return response()->json(self::showPayload($servicingOrder->fresh()->load(self::detailRelations())));
    }

    /**
     * DELETE /api/servicing-orders/{id}
     *
     * Soft-deletes an abandoned draft. Restricted to the pre-release statuses:
     * anything the warehouse has seen is cancelled instead, so the document
     * survives for audit. Restores the parity every other transactional module
     * has — the route was lost when DebitMemoController was retired.
     */
    public function destroy(ServicingOrder $servicingOrder): JsonResponse
    {
        if (! in_array($servicingOrder->doc_status_name, self::DELETABLE_STATUSES, true)) {
            return response()->json([
                'message' => 'Only '.implode(' / ', self::DELETABLE_STATUSES).' servicing orders can be deleted. Cancel it instead.',
            ], 422);
        }

        // Header-only soft delete, as every other document controller does.
        // The lines deliberately stay: ServicingOrderLine has no SoftDeletes, so
        // deleting them here would be a hard delete under a soft-deleted header
        // and a restore would bring back an empty document. They are only ever
        // read through the header relation, so they vanish with it.
        $servicingOrder->delete();

        EntityChanged::dispatch('servicing-orders', $servicingOrder->id, 'deleted');

        return response()->json(null, 204);
    }

    /**
     * POST /api/servicing-orders/{id}/claim
     */
    public function claim(Request $request, ServicingOrder $servicingOrder): JsonResponse
    {
        if (! in_array($servicingOrder->doc_status_name, ['RELEASED', 'POSTED'], true)) {
            return response()->json(['message' => 'Only RELEASED or POSTED orders can be claimed.'], 422);
        }
        if ($servicingOrder->pay_status_name !== 'UNCLAIMED') {
            return response()->json(['message' => 'Order is not UNCLAIMED.'], 422);
        }

        $servicingOrder->update([
            'pay_status_id' => PayStatus::idFor('CLAIMED'),
            'updated_by' => $request->user()?->id,
        ]);

        $servicingOrder->logAuditAction('claimed', ['pay_status' => 'UNCLAIMED'], ['pay_status' => 'CLAIMED']);

        EntityChanged::dispatch('servicing-orders', $servicingOrder->id, 'claimed');

        return response()->json($servicingOrder->fresh());
    }

    /**
     * POST /api/servicing-orders/{id}/cancel
     */
    public function cancel(Request $request, ServicingOrder $servicingOrder): JsonResponse
    {
        $request->validate([
            'cancelled_reason' => ['required', 'string', 'max:30'],
        ]);

        // Only LOADING (per spec) — pre-completion scan rows can be cancelled
        // via destroy(). Post-LOADING rows enter the irreversible territory.
        if ($servicingOrder->doc_status_name !== 'LOADING') {
            return response()->json(['message' => 'Only LOADING servicing orders can be cancelled.'], 422);
        }

        $servicingOrder->update([
            'doc_status_id' => DocStatus::idFor('CANCELLED'),
            'cancelled_at' => now(),
            'cancelled_by' => $request->user()?->id,
            'cancelled_reason' => $request->input('cancelled_reason'),
            'updated_by' => $request->user()?->id,
        ]);

        $servicingOrder->logAuditAction(
            'cancelled',
            ['doc_status' => 'LOADING'],
            ['doc_status' => 'CANCELLED'],
            ['reason' => $request->input('cancelled_reason')],
        );

        EntityChanged::dispatch('servicing-orders', $servicingOrder->id, 'cancelled');

        return response()->json(self::showPayload($servicingOrder->fresh()->load(self::detailRelations())));
    }

    /**
     * Audit history — creator + timestamps + full event trail (header +
     * ServicingOrderLine morph events). Separated from show() so the detail
     * payload stays lean.
     */
    public function auditTrails(ServicingOrder $servicingOrder): JsonResponse
    {
        $servicingOrder->load('creator:id,name,code');

        $columns = ['id', 'user_id', 'action', 'old_values', 'new_values', 'metadata', 'created_at', 'auditable_type', 'auditable_id'];

        $parentEvents = $servicingOrder->auditTrails()->with('user:id,name')->get($columns);

        $lineIds = $servicingOrder->lines()->pluck('id');
        $lineEvents = AuditTrail::query()
            ->with('user:id,name')
            ->where('auditable_type', (new ServicingOrderLine)->getMorphClass())
            ->where(function ($q) use ($servicingOrder, $lineIds) {
                $q->whereIn('auditable_id', $lineIds)
                    ->orWhereRaw("(new_values->>'servicing_order_id')::int = ?", [$servicingOrder->id])
                    ->orWhereRaw("(old_values->>'servicing_order_id')::int = ?", [$servicingOrder->id]);
            })
            ->get($columns);

        $events = $parentEvents->concat($lineEvents)
            ->sortByDesc(fn ($e) => [$e->created_at->getTimestamp(), $e->id])
            ->values();

        return response()->json([
            'creator' => $servicingOrder->creator,
            'created_at' => $servicingOrder->created_at,
            'updated_at' => $servicingOrder->updated_at,
            'events' => $events,
        ]);
    }

    public function print(ServicingOrder $servicingOrder, Request $request): Response|JsonResponse
    {
        if ($servicingOrder->doc_status_name === 'CANCELLED') {
            return response()->json(['message' => 'A cancelled servicing order cannot be printed.'], 422);
        }

        $action = $servicingOrder->lastAuditedAt('printed') ? 'reprinted' : 'printed';
        $servicingOrder->update([
            'printed_at' => now(),
            'printed_by' => $request->user()?->id,
        ]);
        $servicingOrder->logAuditAction($action);
        EntityChanged::dispatch('servicing-orders', $servicingOrder->id, 'updated');

        $content = ServicingOrderPdfService::generate($servicingOrder->load(self::detailRelations()));

        return response($content, 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => "inline; filename=\"SVC-{$servicingOrder->id}.pdf\"",
        ]);
    }

    /**
     * GET /print/servicing-orders/{id}/picklist
     *
     * The warehouse pick sheet (legacy TDMS017/TDMS018), not the supplier
     * document. Legacy prompted for Picker + Remarks before printing, so both
     * arrive as query params and are persisted onto the header — the prompt is
     * the capture point, and a reprint then carries what was actually picked.
     *
     * Prints all three copies by default; `copies` narrows it to a subset when
     * only one has been lost. A second print of the same document is stamped
     * *** REPRINT ***, decided from the audit trail rather than a flag column.
     */
    public function printPicklist(ServicingOrder $servicingOrder, Request $request): Response|JsonResponse
    {
        $validated = $request->validate([
            'picker' => ['nullable', 'string', 'max:35'],
            'remarks' => ['nullable', 'string', 'max:100'],
            'copies' => ['nullable', 'array'],
            'copies.*' => ['string', 'in:'.implode(',', ServicingPicklistPdfService::COPIES)],
        ]);

        if ($servicingOrder->doc_status_name === 'CANCELLED') {
            return response()->json(['message' => 'A cancelled servicing order has no pick sheet.'], 422);
        }

        // Nothing to pick before the office has priced the count.
        if ($servicingOrder->doc_status_name === 'SCAN_STAGED' || $servicingOrder->doc_status_name === 'COMPLETING') {
            return response()->json(['message' => 'Complete the scan before printing a pick sheet.'], 422);
        }

        $isReprint = $servicingOrder->lastAuditedAt('picklist-printed') !== null;

        $content = DB::transaction(function () use ($servicingOrder, $validated, $request, $isReprint) {
            $header = array_filter([
                'picker' => $validated['picker'] ?? null,
                'remarks' => $validated['remarks'] ?? null,
            ], fn ($v) => $v !== null && $v !== '');

            if ($header !== []) {
                $servicingOrder->update($header + ['updated_by' => $request->user()?->id]);
            }

            $servicingOrder->logAuditAction($isReprint ? 'picklist-reprinted' : 'picklist-printed');

            return ServicingPicklistPdfService::generate(
                $servicingOrder->fresh()->load(self::detailRelations()),
                $isReprint,
                $validated['copies'] ?? null,
            );
        });

        EntityChanged::dispatch('servicing-orders', $servicingOrder->id, 'updated');

        return response($content, 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => "inline; filename=\"SVC-PICK-{$servicingOrder->id}.pdf\"",
        ]);
    }

    /** Relations returned by detail-shaped responses. */
    private static function detailRelations(): array
    {
        return [
            'supplier:id,name,code',
            'customer:id,name,code',
            'lines',
            // Cost + price columns ride along so the completion form can seed a
            // scanned line's price from the item at the order's price level.
            'lines.item:id,code,description,short_description,'
                .'piece_barcode,case_barcode,case_conversion,whole_barcode,whole_conversion,'
                .'supplier_cost,unit_supplier_cost,cost_net,unit_cost_net,'
                .'piece_price_1,piece_price_2,piece_price_3,piece_price_4,piece_price_5,piece_price_6,piece_price_7,'
                .'case_price_1,case_price_2,case_price_3,case_price_4,case_price_5,case_price_6,case_price_7,'
                .'whole_price_1,whole_price_2,whole_price_3,whole_price_4,whole_price_5,whole_price_6,whole_price_7',
        ];
    }

    /**
     * Build a persisted line from a formal create/update payload. Resolves the
     * item by code, the CS/WH conversion from the item master (rejecting
     * units with none), then the cascading-discount + service-charge math that
     * mirrors {@see ServicingOrderCompleteService}.
     */
    private function lineAttributes(array $in, int $index, ?int $supplierId): array
    {
        $item = Item::where('code', $in['item_code'])->firstOrFail();
        $uom = $in['uom'] ?? 'PC';
        $conv = $this->conversionFor($item, $uom, $index);
        $qty = (float) ($in['qty'] ?? 0);
        $price = (float) ($in['price'] ?? 0);

        // Price is per ENTERED unit (a case's figure on a CS line), so the
        // amount is qty × price; `conv` is stored for the piece count.
        $amount = round($qty * $price, 2);
        $gross = SalesCalculationService::applyCascadingDiscount(
            $amount,
            (float) ($in['discount_1'] ?? 0), (float) ($in['discount_2'] ?? 0),
            (float) ($in['discount_3'] ?? 0), (float) ($in['discount_4'] ?? 0),
            (float) ($in['discount_5'] ?? 0), (float) ($in['discount_additional'] ?? 0),
        );
        $discAmount = round($amount - $gross, 2);

        $svcCode = (int) ($in['svc_code'] ?? 0);
        $svcPct = (float) ($in['svc_percentage'] ?? 0);
        $svcFlat = (float) ($in['svc_flat_amount'] ?? 0);
        $svcAmount = SalesCalculationService::serviceCharge($svcCode, $gross, $svcPct, $svcFlat, $qty);

        return [
            'line_number' => $index + 1,
            'sort_order' => $index + 1,
            'item_id' => $item->id,
            'item_description' => $item->short_description ?? $item->description,
            'qty' => $qty,
            'uom' => $uom,
            'conversion' => $conv,
            'price' => $price,
            'amount' => $amount,
            'gross' => $gross,
            'vat' => SalesCalculationService::calculateVatInclusive($gross + $svcAmount),
            'discount_code' => $in['disc_code'] ?? null,
            'discount_1' => (float) ($in['discount_1'] ?? 0),
            'discount_2' => (float) ($in['discount_2'] ?? 0),
            'discount_3' => (float) ($in['discount_3'] ?? 0),
            'discount_4' => (float) ($in['discount_4'] ?? 0),
            'discount_5' => (float) ($in['discount_5'] ?? 0),
            'discount_additional' => (float) ($in['discount_additional'] ?? 0),
            'discount_amount' => $discAmount,
            'service_code' => $svcCode,
            'service_percent' => $svcPct,
            'service_additional' => $svcFlat,
            'service_amount' => $svcAmount,
            'return_type' => $in['return_type'] ?? 'GOOD',
            'supplier_id' => $supplierId,
            'item_type' => $item->type,

            // Traceability. The `with_*` flags mirror the legacy per-line
            // "has serial" / "has expiry" toggles and are derived from what was
            // actually entered rather than asked for separately — a line with a
            // serial number is by definition a serialised line.
            'serial_no' => self::trimmedOrNull($in['serial_no'] ?? null),
            'lot_no' => self::trimmedOrNull($in['lot_no'] ?? null),
            'expiry' => $in['expiry'] ?? null,
            'with_serial' => filled($in['serial_no'] ?? null),
            'with_expiry' => filled($in['expiry'] ?? null),
        ];
    }

    /** Empty strings from the form become NULL, not ''. */
    private static function trimmedOrNull(?string $value): ?string
    {
        $value = trim((string) $value);

        return $value === '' ? null : $value;
    }

    private function conversionFor(Item $item, string $uom, int $index): float
    {
        if ($uom === 'PC') {
            return 1.0;
        }
        $field = ['CS' => 'case_conversion', 'WH' => 'whole_conversion'][$uom] ?? null;
        if (! $field) {
            return 1.0;
        }
        $conversion = (float) ($item->{$field} ?? 0);
        if ($conversion <= 0) {
            throw ValidationException::withMessages([
                "lines.{$index}.uom" => 'Unit has no Conversion! Item '.($item->code ?? $item->id)." has no {$uom} conversion configured.",
            ]);
        }

        return $conversion;
    }

    /**
     * Roll up header totals from the order's lines + header discounts, per the
     * spec: gross_amount = SUM(line.gross); dm_amount = gross + SUM(svc).
     */
    private function recomputeTotals(ServicingOrder $order, array $validated): void
    {
        $lines = $order->lines()->get();
        $totalSvc = (float) $lines->sum('service_amount');
        $rollups = $lines->map(fn ($l) => ['amount' => (float) $l->amount, 'gross' => (float) $l->gross])->all();

        $header = SalesCalculationService::calculateHeaderTotals(
            $rollups,
            (float) ($validated['pdisc1'] ?? $order->percent_discount_1 ?? 0),
            (float) ($validated['pdisc2'] ?? $order->percent_discount_2 ?? 0),
            (float) ($validated['pdisc3'] ?? $order->percent_discount_3 ?? 0),
            (float) ($validated['pdisc4'] ?? $order->percent_discount_4 ?? 0),
            (float) ($validated['pdisc5'] ?? $order->percent_discount_5 ?? 0),
            (float) ($validated['additional_disc'] ?? $order->additional_discount ?? 0),
        );

        $dmAmount = round($header['final_amount'] + $totalSvc, 2);

        $order->update([
            'gross_amount' => $header['gross_amount'],
            'item_amount' => $header['item_amount'],
            'discount_amount' => $header['discount_amount'],
            'item_discount_amount' => $header['discount_amount'],
            'dm_amount' => $dmAmount,
            'dm_vat' => SalesCalculationService::calculateVatInclusive($dmAmount),
            'dm_qty' => (float) $lines->sum('qty'),
        ]);
    }

    private function headerRules(bool $isUpdate = false): array
    {
        $req = $isUpdate ? 'sometimes' : 'required';

        return [
            'dm_date' => [$req, 'date'],
            'supplier_code' => [$req, 'string', 'exists:suppliers,code'],
            'customer_code' => [$req, 'string', 'exists:customers,code'],
            'location' => ['nullable', 'in:STOCKROOM,SELLING AREA,BAD ORDER'],
            'doc_type' => ['nullable', 'in:'.implode(',', self::DOC_TYPES)],
            'price_level' => ['nullable', 'integer'],
            'ref_no' => ['nullable', 'string', 'max:15'],
            'remarks' => ['nullable', 'string', 'max:100'],
            'picker' => ['nullable', 'string', 'max:35'],
            'discount_code' => ['nullable', 'integer'],
            'pdisc1' => ['nullable', 'numeric', 'min:0', 'max:100'],
            'pdisc2' => ['nullable', 'numeric', 'min:0', 'max:100'],
            'pdisc3' => ['nullable', 'numeric', 'min:0', 'max:100'],
            'pdisc4' => ['nullable', 'numeric', 'min:0', 'max:100'],
            'pdisc5' => ['nullable', 'numeric', 'min:0', 'max:100'],
            'additional_disc' => ['nullable', 'numeric', 'min:0'],
        ];
    }

    private function lineRules(): array
    {
        return [
            'lines' => ['required', 'array', 'min:1'],
            'lines.*.id' => ['nullable', 'integer'],
            'lines.*.item_code' => ['required', 'string', 'exists:items,code'],
            'lines.*.qty' => ['required', 'numeric', 'gt:0'],
            'lines.*.uom' => ['nullable', 'string', 'max:6'],
            'lines.*.price' => ['required', 'numeric', 'min:0'],
            'lines.*.return_type' => ['nullable', 'in:GOOD,B.O.,LOOSE'],
            ...self::serviceChargeRules(),
            ...self::lineDiscountRules(),
            ...self::traceabilityRules(),
        ];
    }

    /**
     * Service-charge entry. Mode 3 (AMOUNT per QTY) reuses `svc_flat_amount` as
     * the per-unit rate — legacy stored both flat modes in the same field and
     * distinguished them by the code alone.
     *
     * @return array<string, array<int, string>>
     */
    private static function serviceChargeRules(): array
    {
        return [
            'lines.*.svc_code' => ['required', 'integer', 'in:'.implode(',', SalesCalculationService::SERVICE_CODES)],
            'lines.*.svc_percentage' => ['nullable', 'numeric', 'min:0', 'max:100'],
            'lines.*.svc_flat_amount' => ['nullable', 'numeric', 'min:0'],
        ];
    }

    /** @return array<string, array<int, string>> */
    private static function lineDiscountRules(): array
    {
        $rules = ['lines.*.disc_code' => ['nullable', 'integer']];

        foreach (range(1, 5) as $tier) {
            $rules["lines.*.discount_{$tier}"] = ['nullable', 'numeric', 'min:0', 'max:100'];
        }
        $rules['lines.*.discount_additional'] = ['nullable', 'numeric', 'min:0'];

        return $rules;
    }

    /**
     * Serial / lot / expiry. Column widths are 20 chars (see the lines
     * migration), so the rules cap there rather than letting Postgres truncate.
     *
     * @return array<string, array<int, string>>
     */
    private static function traceabilityRules(): array
    {
        return [
            'lines.*.serial_no' => ['nullable', 'string', 'max:20'],
            'lines.*.lot_no' => ['nullable', 'string', 'max:20'],
            'lines.*.expiry' => ['nullable', 'date'],
        ];
    }
}
