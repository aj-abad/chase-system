<?php

namespace App\Http\Controllers;

use App\Events\EntityChanged;
use App\Http\Controllers\Concerns\DiffsLineItems;
use App\Http\Controllers\Concerns\ResolvesConcurrentUpdate;
use App\Models\AuditTrail;
use App\Models\DocStatus;
use App\Models\Item;
use App\Models\PurchaseOrder;
use App\Models\PurchaseOrderItem;
use App\Models\StockReceiving;
use App\Services\PurchaseOrderPdfService;
use App\Services\SalesCalculationService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\DB;

class PurchaseOrderController extends Controller
{
    use DiffsLineItems;
    use ResolvesConcurrentUpdate;

    private const ENDPOINT = 'purchase-orders';

    /** Single source of truth for detail-payload eager loads. */
    public static function detailRelations(): array
    {
        return ['supplier', 'items', 'creator:id,name'];
    }

    private static function pdfResponse(string $content, int|string $id): Response
    {
        return response($content, 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => "inline; filename=\"PO-{$id}.pdf\"",
        ]);
    }

    /**
     * Build purchase-order line attributes. The unit cost is per ENTERED unit —
     * a CS line carries the case cost, not the piece cost — so item cost is
     * qty × unit cost with no conversion factor (legacy POUCOST/POICOST; every
     * migrated line foots that way, and the receiving side copies the figure
     * across unchanged). `conversion` is kept for the piece count only.
     * Shared by store() and update().
     *
     * @param  array<int, array<string, mixed>>  $items
     * @return array{0: array<int, array<string, mixed>>, 1: float, 2: float} [$lineData, $totalAmount, $totalQty]
     */
    private function buildLines(array $items): array
    {
        $lineData = [];
        $totalAmount = 0;
        $totalQty = 0;

        // On-hand is snapshotted per line at order time — it is the buyer's
        // justification for the quantity, and reading it live later would show
        // today's stock next to a months-old order.
        $stocks = Item::whereIn('id', array_filter(array_column($items, 'item_id')))
            ->get(['id', 'stock_stockroom', 'stock_selling_area', 'stock_bad_order'])
            ->keyBy('id');

        foreach ($items as $index => $lineInput) {
            $qty = (float) ($lineInput['qty'] ?? 0);
            $conversion = (float) ($lineInput['conversion'] ?? 1);
            $unitCost = (float) ($lineInput['po_unit_cost'] ?? 0);
            $itemCost = round($qty * $unitCost, 2);
            $item = $stocks->get($lineInput['item_id'] ?? null);

            $stockroom = (float) ($item->stock_stockroom ?? 0);
            $sellingArea = (float) ($item->stock_selling_area ?? 0);

            $lineData[] = [
                'line_number' => $index + 1,
                'item_id' => $lineInput['item_id'] ?? null,
                'item_description' => $lineInput['item_description'] ?? null,
                'qty' => $qty,
                'uom' => $lineInput['uom'] ?? null,
                'conversion' => $conversion,
                'po_unit_cost' => $unitCost,
                'po_item_cost' => $itemCost,
                // Per-line VAT, inclusive — legacy printed it beside the amount
                // rather than only rolling it into the header.
                'vat' => SalesCalculationService::calculateVatInclusive($itemCost),
                'stocks' => round($stockroom + $sellingArea, 2),
                'stocks_stockroom' => $stockroom,
                'stocks_selling_area' => $sellingArea,
                'supplier_id' => $lineInput['supplier_id'] ?? null,
            ];

            $totalAmount += $itemCost;
            $totalQty += $qty;
        }

        return [$lineData, round($totalAmount, 2), $totalQty];
    }

    public function index(Request $request): JsonResponse
    {
        $query = PurchaseOrder::with(['supplier:id,name,code']);
        if ($request->boolean('for_receiving')) {
            $query->withStatuses(['POSTED', 'PRINTED'])->whereHas('items');
        }

        if ($search = $request->input('search')) {
            $query->where(function ($q) use ($search) {
                $q->where('purchase_orders.id', 'like', "%{$search}%")
                    ->orWhereHas('supplier', fn ($sq) => $sq->where('name', 'like', "%{$search}%"));
            });
        }

        if ($request->filled('doc_status_id')) {
            $query->whereIn('doc_status_id', explode(',', $request->input('doc_status_id')));
        }
        if ($request->filled('supplier_id')) {
            $query->whereIn('supplier_id', explode(',', $request->input('supplier_id')));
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

        $sortableColumns = [
            'id', 'doc_date', 'po_amount',
        ];

        if (in_array($sortBy, $sortableColumns)) {
            $query->orderByNullsLast($sortBy, $sortDirection);
        } else {
            $query->orderByNullsLast('id', $sortDirection);
        }

        return response()->json($query->paginate($perPage));
    }

    public function show(int $id): JsonResponse
    {
        $po = PurchaseOrder::with(['supplier', 'items'])->findOrFail($id);

        return response()->json($po);
    }

    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate($this->headerRules());
        $request->validate([
            'items' => ['required', 'array', 'min:1'],
            'items.*.item_id' => ['nullable', 'integer'],
            'items.*.item_description' => ['nullable', 'string', 'max:100'],
            'items.*.qty' => ['required', 'numeric', 'gt:0'],
            'items.*.uom' => ['nullable', 'string', 'max:10'],
            'items.*.conversion' => ['nullable', 'numeric', 'min:1'],
            'items.*.po_unit_cost' => ['nullable', 'numeric', 'min:0'],
            'items.*.supplier_id' => ['nullable', 'integer', 'exists:suppliers,id'],
        ]);

        $validated['doc_status_id'] = DocStatus::idFor('OPEN');
        $validated['created_by'] = $request->user()?->id;

        [$lineData, $totalAmount, $totalQty] = $this->buildLines($request->input('items'));
        $validated['po_amount'] = $totalAmount;
        $validated['po_vat'] = round($totalAmount - ($totalAmount / 1.12), 2);
        $validated['po_qty'] = $totalQty;

        $po = DB::transaction(function () use ($validated, $lineData) {
            $po = PurchaseOrder::create($validated);

            foreach ($lineData as $line) {
                $po->items()->create($line);
            }

            return $po;
        });

        return response()->json($po->load(['supplier', 'items']), 201);
    }

    public function update(Request $request, int $id): JsonResponse
    {
        $po = PurchaseOrder::findOrFail($id);

        if ($po->doc_status_name !== 'OPEN') {
            return response()->json(['message' => 'Only OPEN purchase orders can be edited.'], 422);
        }

        if ($conflict = $this->detectUpdateConflicts($request, $po, array_keys($this->headerRules(true)))) {
            return $conflict;
        }

        $validated = $request->validate($this->headerRules(true));
        $validated['updated_by'] = $request->user()?->id;

        DB::transaction(function () use ($po, $validated, $request) {
            if ($request->has('items')) {
                $request->validate([
                    'items' => ['array', 'min:1'],
                    'items.*.qty' => ['required', 'numeric', 'gt:0'],
                ]);

                [$lineData, $totalAmount, $totalQty] = $this->buildLines($request->input('items'));

                // Diff/upsert by item+uom so per-line edits are audited and ids
                // stay stable (see DiffsLineItems) instead of wipe-and-reinsert.
                $clientIds = array_map(fn ($l) => $l['id'] ?? null, $request->input('items'));
                $this->upsertLines(
                    $po->items(),
                    $lineData,
                    $clientIds,
                    fn ($a) => ($a['item_id'] ?? '').'|'.($a['uom'] ?? ''),
                );

                $validated['po_amount'] = $totalAmount;
                $validated['po_vat'] = round($totalAmount - ($totalAmount / 1.12), 2);
                $validated['po_qty'] = $totalQty;
            }

            $po->update($validated);
        });

        EntityChanged::dispatch(self::ENDPOINT, $po->id, 'updated');

        return response()->json($po->fresh()->load(self::detailRelations()));
    }

    public function post(int $id, Request $request): JsonResponse
    {
        $po = PurchaseOrder::findOrFail($id);

        if ($po->doc_status_name !== 'OPEN') {
            return response()->json(['message' => 'Only OPEN purchase orders can be posted.'], 422);
        }

        $po->update([
            'doc_status_id' => DocStatus::idFor('POSTED'),
            'posted_by_id' => $request->user()?->id,
            'posted_at' => now(),
            'updated_by' => $request->user()?->id,
        ]);

        $po->logAuditAction('posted', ['doc_status' => 'OPEN'], ['doc_status' => 'POSTED']);

        EntityChanged::dispatch(self::ENDPOINT, $po->id, 'posted');

        return response()->json($po->fresh()->load(['supplier', 'items']));
    }

    public function unpost(int $id, Request $request): JsonResponse
    {
        $request->validate(['unposted_reason' => ['required', 'string', 'max:30']]);

        $po = PurchaseOrder::findOrFail($id);

        if (! in_array($po->doc_status_name, ['POSTED', 'PRINTED'], true)) {
            return response()->json(['message' => 'Only POSTED purchase orders can be unposted.'], 422);
        }

        // Downstream guard — a PO that has been received against cannot be unposted
        // until that receiving is cancelled (a PO post moves no stock, so there is
        // nothing else to reverse).
        $rr = StockReceiving::where('po_number', $po->id)
            ->where('doc_status_id', '!=', DocStatus::idFor('CANCELLED'))
            ->value('id');
        if ($rr) {
            return response()->json([
                'message' => "Cannot unpost: stock receiving #{$rr} has been created against this purchase order.",
            ], 422);
        }

        $po->update([
            'doc_status_id' => DocStatus::idFor('OPEN'),
            'updated_by' => $request->user()?->id,
        ]);

        $po->logAuditAction(
            'unposted',
            ['doc_status' => 'POSTED'],
            ['doc_status' => 'OPEN'],
            ['reason' => $request->input('unposted_reason')],
        );

        EntityChanged::dispatch(self::ENDPOINT, $po->id, 'unposted');

        return response()->json($po->fresh()->load(self::detailRelations()));
    }

    /**
     * POST /api/purchase-orders/{id}/close
     *
     * Legacy "Close P.O." — the buyer is done with this order, whether the last
     * receipt completed it or the outstanding balance was written off. Closing
     * is what stops a part-received PO from sitting in the open list forever.
     *
     * Deliberately allowed on a partly-received PO: abandoning a balance is the
     * main reason the action exists. The remaining quantity is reported back so
     * the caller can show what was given up on.
     */
    public function close(int $id, Request $request): JsonResponse
    {
        $request->validate(['closed_reason' => ['required', 'string', 'max:30']]);

        $po = PurchaseOrder::findOrFail($id);
        $status = $po->doc_status_name;

        if (! in_array($status, ['POSTED', 'PRINTED'], true)) {
            return response()->json(['message' => 'Only POSTED or PRINTED purchase orders can be closed.'], 422);
        }

        $outstanding = round(max(0, (float) ($po->po_qty ?? 0) - (float) ($po->rr_qty ?? 0)), 2);

        $po->update([
            'doc_status_id' => DocStatus::idFor('CLOSED'),
            'updated_by' => $request->user()?->id,
        ]);

        $po->logAuditAction('closed', ['doc_status' => $status], ['doc_status' => 'CLOSED'], [
            'reason' => $request->input('closed_reason'),
            'outstanding_qty' => $outstanding,
        ]);

        EntityChanged::dispatch(self::ENDPOINT, $po->id, 'closed');

        return response()->json([
            'purchase_order' => $po->fresh()->load(self::detailRelations()),
            'outstanding_qty' => $outstanding,
        ]);
    }

    /**
     * POST /api/purchase-orders/{id}/reopen
     *
     * Beyond legacy, which had no way back: a PO closed by mistake would
     * otherwise be stuck, since a posted PO cannot be deleted either. Returns it
     * to POSTED so receiving can continue.
     */
    public function reopen(int $id, Request $request): JsonResponse
    {
        $po = PurchaseOrder::findOrFail($id);

        if ($po->doc_status_name !== 'CLOSED') {
            return response()->json(['message' => 'Only CLOSED purchase orders can be reopened.'], 422);
        }

        $po->update([
            'doc_status_id' => DocStatus::idFor('POSTED'),
            'updated_by' => $request->user()?->id,
        ]);

        $po->logAuditAction('reopened', ['doc_status' => 'CLOSED'], ['doc_status' => 'POSTED']);

        EntityChanged::dispatch(self::ENDPOINT, $po->id, 'updated');

        return response()->json($po->fresh()->load(self::detailRelations()));
    }

    /**
     * GET /api/purchase-orders/suggested
     *
     * Legacy "Suggested P.O." (TPO010): the items a supplier should be
     * reordered, derived from stock against each item's reorder point.
     *
     * This proposes lines rather than creating a document. The buyer always
     * adjusted the suggestion before committing it, and a read-only proposal
     * keeps that judgement where it belongs — the client posts the accepted
     * lines through the normal store().
     *
     * Suggested quantity tops the item back up to its reorder point, then
     * rounds up to the order minimum so the order is actually placeable.
     */
    public function suggested(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'supplier_id' => ['required', 'integer', 'exists:suppliers,id'],
            'include_zero_reorder' => ['nullable', 'boolean'],
        ]);

        $onHand = 'coalesce(stock_stockroom, 0) + coalesce(stock_selling_area, 0)';

        $query = Item::query()
            ->where('supplier_id', $validated['supplier_id'])
            ->where(fn ($q) => $q->whereNull('inactive')->orWhere('inactive', false))
            ->whereRaw("({$onHand}) <= coalesce(stock_reorder_point, 0)");

        // An item with no reorder point set is only "below" it at zero stock, so
        // by default those are left out — otherwise every unconfigured item in
        // the catalogue floods the suggestion.
        if (! $request->boolean('include_zero_reorder')) {
            $query->where('stock_reorder_point', '>', 0);
        }

        $items = $query->orderBy('code')
            ->get([
                'id', 'code', 'description', 'short_description', 'order_uom', 'order_conversion',
                'stock_stockroom', 'stock_selling_area', 'stock_bad_order',
                'stock_reorder_point', 'order_minimum', 'supplier_cost', 'supplier_id',
            ]);

        $lines = $items->map(function (Item $item) {
            $stocks = (float) ($item->stock_stockroom ?? 0) + (float) ($item->stock_selling_area ?? 0);
            $reorderPoint = (float) ($item->stock_reorder_point ?? 0);
            $minimum = (float) ($item->order_minimum ?? 0);

            $shortfall = max(0, $reorderPoint - $stocks);
            $qty = $minimum > 0 ? ceil($shortfall / $minimum) * $minimum : $shortfall;

            return [
                'item_id' => $item->id,
                'item_code' => $item->code,
                'item_description' => $item->short_description ?? $item->description,
                'uom' => $item->order_uom ?? 'PC',
                'conversion' => (float) ($item->order_conversion ?? 1),
                'stocks' => round($stocks, 2),
                'stock_reorder_point' => $reorderPoint,
                'order_minimum' => $minimum,
                'qty' => round(max($qty, $minimum > 0 ? $minimum : 1), 2),
                'po_unit_cost' => (float) ($item->supplier_cost ?? 0),
                'supplier_id' => $item->supplier_id,
            ];
        })->values();

        return response()->json([
            'data' => $lines,
            'meta' => [
                'supplier_id' => (int) $validated['supplier_id'],
                'count' => $lines->count(),
                'estimated_amount' => round($lines->sum(fn ($l) => $l['qty'] * $l['po_unit_cost']), 2),
            ],
        ]);
    }

    public function print(int $id, Request $request): Response|JsonResponse
    {
        $po = PurchaseOrder::findOrFail($id);
        $status = $po->doc_status_name;

        if (! in_array($status, ['POSTED', 'PRINTED'], true)) {
            return response()->json(['message' => 'Only POSTED purchase orders can be printed.'], 422);
        }

        $action = $po->lastAuditedAt('printed') ? 'reprinted' : 'printed';

        if ($status !== 'PRINTED') {
            $po->update([
                'doc_status_id' => DocStatus::idFor('PRINTED'),
                'updated_by' => $request->user()?->id,
            ]);
            $po->logAuditAction($action, ['doc_status' => $status], ['doc_status' => 'PRINTED']);
        } else {
            $po->logAuditAction($action);
        }

        EntityChanged::dispatch(self::ENDPOINT, $po->id, 'updated');

        // "With Cost?" — the supplier's copy lists what is being ordered, the
        // internal copy also lists what it costs. Defaults to the costed copy
        // because that is what the buyer prints for themselves.
        $withCost = ! $request->has('with_cost') || $request->boolean('with_cost');

        return self::pdfResponse(PurchaseOrderPdfService::generate($po->fresh(), $withCost), $po->id);
    }

    public function cancel(int $id, Request $request): JsonResponse
    {
        $request->validate([
            'cancelled_reason' => ['required', 'string', 'max:30'],
        ]);

        $po = PurchaseOrder::findOrFail($id);

        if ($po->doc_status_name !== 'OPEN') {
            return response()->json(['message' => 'Only OPEN purchase orders can be cancelled.'], 422);
        }

        $po->update([
            'doc_status_id' => DocStatus::idFor('CANCELLED'),
            'cancelled_reason' => $request->input('cancelled_reason'),
            'updated_by' => $request->user()?->id,
        ]);

        $po->logAuditAction(
            'cancelled',
            ['doc_status' => 'OPEN'],
            ['doc_status' => 'CANCELLED'],
            ['reason' => $request->input('cancelled_reason')],
        );

        EntityChanged::dispatch(self::ENDPOINT, $po->id, 'cancelled');

        return response()->json($po->fresh()->load(['supplier', 'items']));
    }

    public function auditTrails(int $id): JsonResponse
    {
        $purchaseOrder = PurchaseOrder::findOrFail($id);
        $purchaseOrder->load('creator:id,name,code');

        $columns = ['id', 'user_id', 'action', 'old_values', 'new_values', 'metadata', 'created_at', 'auditable_type', 'auditable_id'];

        $parentEvents = $purchaseOrder->auditTrails()->with('user:id,name')->get($columns);

        // Line-item audits live on the PurchaseOrderItem morph. Match surviving lines
        // by auditable_id (an `updated` event only snapshots the changed columns —
        // not the unchanged purchase_order_id — so a JSON lookup alone misses edits),
        // and deleted lines (whose id is gone) by the JSON purchase_order_id that
        // created/deleted snapshots carry.
        $itemIds = $purchaseOrder->items()->pluck('id');

        $itemEvents = AuditTrail::query()
            ->with('user:id,name')
            ->where('auditable_type', (new PurchaseOrderItem)->getMorphClass())
            ->where(function ($q) use ($id, $itemIds) {
                $q->whereIn('auditable_id', $itemIds)
                    ->orWhereRaw("(new_values->>'purchase_order_id')::int = ?", [$id])
                    ->orWhereRaw("(old_values->>'purchase_order_id')::int = ?", [$id]);
            })
            ->get($columns);

        $events = $parentEvents->concat($itemEvents)
            ->sortByDesc(fn ($e) => [$e->created_at->getTimestamp(), $e->id])
            ->values();

        return response()->json([
            'creator' => $purchaseOrder->creator,
            'created_at' => $purchaseOrder->created_at,
            'updated_at' => $purchaseOrder->updated_at,
            'events' => $events,
        ]);
    }

    public function destroy(int $id): JsonResponse
    {
        $po = PurchaseOrder::findOrFail($id);

        if ($po->doc_status_name !== 'OPEN') {
            return response()->json(['message' => 'Only OPEN purchase orders can be deleted.'], 422);
        }

        $po->delete();

        EntityChanged::dispatch(self::ENDPOINT, $po->id, 'deleted');

        return response()->json(null, 204);
    }

    private function headerRules(bool $isUpdate = false): array
    {
        return [
            'doc_date' => [$isUpdate ? 'sometimes' : 'required', 'date'],
            'supplier_id' => [$isUpdate ? 'sometimes' : 'required', 'integer'],
            'location' => ['nullable', 'in:STOCKROOM,SELLING AREA'],
            'terms' => ['nullable', 'numeric'],
            'payment_terms' => ['nullable', 'string', 'max:20'],
            'delivery_date' => ['nullable', 'date'],
            'remarks' => ['nullable', 'string', 'max:100'],
            'ref_no' => ['nullable', 'string', 'max:20'],
            'ref_date' => ['nullable', 'date'],
            'branch_id' => ['nullable', 'integer', 'exists:branches,id'],
        ];
    }
}
