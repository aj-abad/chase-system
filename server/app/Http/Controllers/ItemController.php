<?php

namespace App\Http\Controllers;

use App\Events\EntityChanged;
use App\Models\CostHistory;
use App\Models\Customer;
use App\Models\DocStatus;
use App\Models\Item;
use App\Models\ItemHistory;
use App\Models\OrderSlipItem;
use App\Models\StockLocation;
use App\Models\StockReceivingItem;
use App\Services\CodeGeneratorService;
use App\Services\ItemLedgerService;
use App\Services\SalesCalculationService;
use Carbon\CarbonImmutable;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class ItemController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $query = Item::with(['department', 'classification', 'category', 'subCategory', 'supplier']);

        if ($search = $request->input('search')) {
            $query->where(function ($q) use ($search) {
                $q->where('code', 'ilike', "%{$search}%")
                    ->orWhere('description', 'ilike', "%{$search}%")
                    ->orWhere('short_description', 'ilike', "%{$search}%")
                    ->orWhere('lookup_code', 'ilike', "%{$search}%")
                    ->orWhere('piece_barcode', 'ilike', "%{$search}%")
                    ->orWhere('case_barcode', 'ilike', "%{$search}%")
                    ->orWhere('whole_barcode', 'ilike', "%{$search}%");
            });
        }

        if ($request->filled('department_id')) {
            $query->whereIn('department_id', explode(',', $request->input('department_id')));
        }
        if ($request->filled('classification_id')) {
            $query->whereIn('classification_id', explode(',', $request->input('classification_id')));
        }
        if ($request->filled('category_id')) {
            $query->whereIn('category_id', explode(',', $request->input('category_id')));
        }
        if ($request->filled('sub_category_id')) {
            $query->whereIn('sub_category_id', explode(',', $request->input('sub_category_id')));
        }
        if ($request->filled('supplier_id')) {
            $query->whereIn('supplier_id', explode(',', $request->input('supplier_id')));
        }
        if ($request->filled('supplier_code')) {
            $query->whereHas('supplier', fn ($q) => $q->where('code', $request->input('supplier_code')));
        }
        if ($request->filled('inactive')) {
            $query->whereIn('inactive', explode(',', $request->input('inactive')));
        }

        // Multi-value column filters: ?filter[column]=val1,val2
        if ($filters = $request->input('filter')) {
            foreach ((array) $filters as $column => $values) {
                if ($this->isFilterableColumn($column)) {
                    $valuesArray = is_string($values) ? explode(',', $values) : (array) $values;
                    $query->whereIn($column, $valuesArray);
                }
            }
        }

        // Transaction entry treats a complete code/barcode as an exact lookup.
        // Apply this after supplier filters so a code cannot escape its supplier.
        if ($request->boolean('lookup') && $request->filled('search')) {
            $term = trim($request->input('search'));
            $exact = (clone $query)->where(function ($q) use ($term) {
                $q->whereRaw('lower(code) = lower(?)', [$term]);
                foreach (['lookup_code', 'piece_barcode', 'case_barcode', 'whole_barcode'] as $column) {
                    $q->orWhere($column, $term);
                }
            });
            if ($exact->exists()) {
                $query = $exact;
            }
        }

        $perPage = $request->input('per_page', 100);

        // Sorting
        $sortBy = $request->input('sort_by', 'code');
        $sortDirection = $request->input('sort_direction', 'asc');
        $sortDirection = in_array($sortDirection, ['asc', 'desc']) ? $sortDirection : 'asc';

        $sortableColumns = ['code', 'description', 'piece_barcode', 'piece_price_4', 'stock_selling_area', 'inactive'];
        $relationSorts = [
            'department' => ['departments', 'department_id', 'name'],
            'supplier' => ['suppliers', 'supplier_id', 'name'],
        ];

        if (isset($relationSorts[$sortBy])) {
            [$table, $foreignKey, $relColumn] = $relationSorts[$sortBy];
            $query->leftJoin($table, "items.{$foreignKey}", '=', "{$table}.id")
                ->orderByNullsLast("{$table}.{$relColumn}", $sortDirection)
                ->select('items.*');
        } elseif (in_array($sortBy, $sortableColumns)) {
            $query->orderByNullsLast($sortBy, $sortDirection);
        } else {
            $query->orderByNullsLast('code', $sortDirection);
        }

        return response()->json($query->paginate($perPage));
    }

    public function show(int $id): JsonResponse
    {
        $item = Item::with(['department', 'classification', 'category', 'subCategory', 'supplier', 'creator'])
            ->findOrFail($id);

        return response()->json($item);
    }

    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate($this->validationRules());

        $validated['created_by'] = $request->user()?->id;

        // Initialize stock levels to 0
        $stockFields = [
            'stock_selling_area', 'stock_stockroom', 'stock_bin',
            'stock_bad_order', 'stock_book', 'stock_reorder_point',
            'stock_limit', 'stock_on_order',
        ];
        foreach ($stockFields as $field) {
            $validated[$field] = $validated[$field] ?? 0;
        }

        // Calculate cost_net if cost fields provided
        if (isset($validated['supplier_cost'])) {
            $validated['cost_net'] = ($validated['supplier_cost'] ?? 0)
                - ($validated['cost_discount'] ?? 0)
                + ($validated['cost_add'] ?? 0);
        }

        // `code` is server-issued (10000, 10001, …) unless one is supplied.
        $item = DB::transaction(fn () => Item::create(
            CodeGeneratorService::fill('items', $validated),
        ));

        EntityChanged::dispatch('items', $item->id, 'created');

        return response()->json($item->load(['department', 'classification', 'category', 'subCategory', 'supplier']), 201);
    }

    public function update(Request $request, int $id): JsonResponse
    {
        $item = Item::findOrFail($id);

        $validated = $request->validate($this->validationRules(true, $id));

        // Protect stock fields from direct edit
        $protectedFields = [
            'stock_selling_area', 'stock_stockroom', 'stock_bin',
            'stock_bad_order', 'stock_book', 'stock_on_order',
        ];
        foreach ($protectedFields as $field) {
            unset($validated[$field]);
        }

        $validated['updated_by'] = $request->user()?->id;

        // Recalculate cost_net if cost fields are being updated
        if (isset($validated['supplier_cost']) || isset($validated['cost_discount']) || isset($validated['cost_add'])) {
            $validated['cost_net'] = ($validated['supplier_cost'] ?? $item->supplier_cost ?? 0)
                - ($validated['cost_discount'] ?? $item->cost_discount ?? 0)
                + ($validated['cost_add'] ?? $item->cost_add ?? 0);
        }

        $item->update($validated);

        EntityChanged::dispatch('items', $item->id, 'updated');

        return response()->json($item->load(['department', 'classification', 'category', 'subCategory', 'supplier']));
    }

    public function destroy(int $id): JsonResponse
    {
        $item = Item::findOrFail($id);
        $item->delete();

        EntityChanged::dispatch('items', $id, 'deleted');

        return response()->json(null, 204);
    }

    public function auditTrails(int $id): JsonResponse
    {
        $item = Item::findOrFail($id);
        $item->load('creator:id,name,code');

        $events = $item->auditTrails()
            ->with('user:id,name')
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->get(['id', 'user_id', 'action', 'old_values', 'new_values', 'metadata', 'created_at', 'auditable_type', 'auditable_id']);

        return response()->json([
            'creator' => $item->creator,
            'created_at' => $item->created_at,
            'updated_at' => $item->updated_at,
            'events' => $events,
        ]);
    }

    public function barcode(string $code): JsonResponse
    {
        $item = Item::where('piece_barcode', $code)
            ->orWhere('case_barcode', $code)
            ->orWhere('whole_barcode', $code)
            ->first();

        if (! $item) {
            return response()->json(['message' => 'No item found for barcode.'], 404);
        }

        // Determine which UOM tier matched
        if ($item->piece_barcode === $code) {
            $uom = 'PC';
            $conversion = 1;
        } elseif ($item->case_barcode === $code) {
            $uom = 'CS';
            $conversion = $item->case_conversion ?? 1;
        } else {
            $uom = 'WH';
            $conversion = $item->whole_conversion ?? 1;
        }

        return response()->json([
            'item_id' => $item->id,
            'item_code' => $item->code,
            'description' => $item->description,
            'short_description' => $item->short_description,
            'uom' => $uom,
            'conversion' => $conversion,
            'supplier_id' => $item->supplier_id,
            'taxable' => $item->taxable,
            'inactive' => $item->inactive,
        ]);
    }

    public function price(int $id, Request $request): JsonResponse
    {
        $request->validate([
            'customer_id' => ['required', 'exists:customers,id'],
            'uom' => ['required', 'string', 'in:PC,CS,WH'],
        ]);

        $item = Item::findOrFail($id);
        $customer = Customer::findOrFail($request->input('customer_id'));
        $uom = $request->input('uom');

        $r = SalesCalculationService::resolveCustomerLinePrice($item, $customer, $uom);

        return response()->json([
            'item_id' => $item->id,
            'item_code' => $item->code,
            'customer_id' => $customer->id,
            'uom' => $uom,
            'price_level' => $r['price_level'],
            'unit_price' => $r['unit_price'],
            'conversion' => $r['conversion'],
            'discounts' => [
                'source' => $r['discount_source'],
                'discount_1' => $r['discount_1'],
                'discount_2' => $r['discount_2'],
                'discount_3' => $r['discount_3'],
                'discount_4' => $r['discount_4'],
                'discount_5' => $r['discount_5'],
                'discount_amount' => $r['discount_amount'],
                // Who shoulders it. Distinct from 'source' above, which says
                // which table the rates came from.
                'charge_to' => $r['discount_charge'],
            ],
            'net_price' => $r['net_price'],
        ]);
    }

    public function cost(int $id): JsonResponse
    {
        $item = Item::findOrFail($id);

        $supplierCost = (float) ($item->supplier_cost ?? 0);

        $d1 = (float) ($item->discount_1 ?? 0);
        $d2 = (float) ($item->discount_2 ?? 0);
        $d3 = (float) ($item->discount_3 ?? 0);
        $d4 = (float) ($item->discount_4 ?? 0);
        $d5 = (float) ($item->discount_5 ?? 0);
        $discountAmount = (float) ($item->discount_amount ?? 0);

        $costAfterDiscount = SalesCalculationService::applyCascadingDiscount($supplierCost, $d1, $d2, $d3, $d4, $d5, $discountAmount);

        $a1 = (float) ($item->addon_1 ?? 0);
        $a2 = (float) ($item->addon_2 ?? 0);
        $a3 = (float) ($item->addon_3 ?? 0);
        $a4 = (float) ($item->addon_4 ?? 0);
        $a5 = (float) ($item->addon_5 ?? 0);
        $addonAmount = (float) ($item->addon_amount ?? 0);

        $totalAddon = $a1 + $a2 + $a3 + $a4 + $a5 + $addonAmount;
        $costNet = round($costAfterDiscount + $totalAddon, 2);

        return response()->json([
            'item_id' => $item->id,
            'item_code' => $item->code,
            'supplier_cost' => $supplierCost,
            'discounts' => [
                'discount_1' => $d1,
                'discount_2' => $d2,
                'discount_3' => $d3,
                'discount_4' => $d4,
                'discount_5' => $d5,
                'discount_amount' => $discountAmount,
            ],
            'cost_after_discount' => $costAfterDiscount,
            'addons' => [
                'addon_1' => $a1,
                'addon_2' => $a2,
                'addon_3' => $a3,
                'addon_4' => $a4,
                'addon_5' => $a5,
                'addon_amount' => $addonAmount,
            ],
            'total_addon' => $totalAddon,
            'cost_net' => $costNet,
        ]);
    }

    /**
     * Lightweight on-hand snapshot for availability warnings during
     * document line entry. Quantities are in piece (base) units; the
     * conversions let callers translate CS/WH line quantities to pieces.
     */
    public function stock(int $id): JsonResponse
    {
        $item = Item::findOrFail($id);

        return response()->json([
            'item_id' => $item->id,
            'item_code' => $item->code,
            'stock_stockroom' => (float) ($item->stock_stockroom ?? 0),
            'stock_selling_area' => (float) ($item->stock_selling_area ?? 0),
            'stock_bin' => (float) ($item->stock_bin ?? 0),
            'stock_bad_order' => (float) ($item->stock_bad_order ?? 0),
            'case_conversion' => (float) ($item->case_conversion ?? 1),
            'whole_conversion' => (float) ($item->whole_conversion ?? 1),
        ]);
    }

    /**
     * Cost & price history (legacy COSTHIST) — every logged cost change for this
     * item, newest first: supplier cost, net cost, the selling prices and the
     * discount/add-on breakdown. Read-only; backs the items/[id] Cost History tab.
     */
    public function costHistory(int $id, Request $request): JsonResponse
    {
        $item = Item::findOrFail($id);

        $rows = CostHistory::where('item_id', $item->id)
            ->orderByDesc('change_date')
            ->orderByDesc('id')
            ->paginate((int) $request->input('per_page', 50));

        return response()->json($rows);
    }

    /**
     * Purchase history — every stock-receiving line for this item, newest first,
     * with the receiving's date, supplier and unit cost. Read-only.
     */
    public function purchaseHistory(int $id, Request $request): JsonResponse
    {
        $item = Item::findOrFail($id);

        $rows = StockReceivingItem::query()
            ->join('stock_receivings', 'stock_receivings.id', '=', 'stock_receiving_items.stock_receiving_id')
            ->leftJoin('suppliers', 'suppliers.id', '=', 'stock_receivings.supplier_id')
            ->whereNull('stock_receivings.deleted_at')
            ->where('stock_receiving_items.item_id', $item->id)
            ->orderByDesc('stock_receivings.rr_date')
            ->orderByDesc('stock_receivings.id')
            ->select([
                'stock_receiving_items.id',
                'stock_receivings.id as stock_receiving_id',
                'stock_receivings.id',
                'stock_receivings.rr_date',
                'suppliers.name as supplier_name',
                'stock_receiving_items.qty',
                'stock_receiving_items.uom',
                'stock_receiving_items.rr_unit_cost',
                'stock_receiving_items.rr_gross_cost',
            ])
            ->paginate((int) $request->input('per_page', 50));

        return response()->json($rows);
    }

    /**
     * Per-location (BIN) stock for this item, from the legacy STKLOC table
     * (stock_locations, keyed by the item's legacy code). Read-only.
     */
    public function locations(int $id): JsonResponse
    {
        $item = Item::findOrFail($id);

        $rows = StockLocation::where('legacy_item_code', $item->code)
            ->orderBy('legacy_location')
            ->get(['id', 'legacy_location', 'stocks']);

        return response()->json(['data' => $rows]);
    }

    /**
     * Booked-items inquiry (legacy TOS010): every open/posted/printed order
     * slip holding this item, with the outstanding booked quantity. Posted
     * lines carry the live commitment in os_qty/os_conversion (reduced as
     * WRRs release stock); OPEN lines count their full entered qty.
     */
    public function bookedOrderSlips(int $id, Request $request): JsonResponse
    {
        $item = Item::findOrFail($id);

        $statusIds = [
            DocStatus::idFor('OPEN'),
            DocStatus::idFor('POSTED'),
            DocStatus::idFor('PRINTED'),
        ];

        $bookedPieces = 'CASE WHEN order_slip_items.os_qty IS NOT NULL'
            .' THEN order_slip_items.os_qty * COALESCE(order_slip_items.os_conversion, 1)'
            .' ELSE order_slip_items.qty * COALESCE(order_slip_items.conversion, 1) END';

        // Legacy data keeps slips POSTED/PRINTED forever after full release
        // (os_qty drained to 0), so only rows with outstanding pieces count —
        // otherwise decades of served history drown the live bookings.
        $base = OrderSlipItem::query()
            ->join('order_slips', 'order_slips.id', '=', 'order_slip_items.order_slip_id')
            ->whereNull('order_slips.deleted_at')
            ->where('order_slip_items.item_id', $item->id)
            ->whereIn('order_slips.doc_status_id', $statusIds)
            ->whereRaw("({$bookedPieces}) > 0");

        $summary = (clone $base)
            ->selectRaw(
                'COUNT(DISTINCT order_slips.id) AS slip_count, '
                ."COALESCE(SUM({$bookedPieces}), 0) AS total_booked_pieces"
            )
            ->first();

        $rows = (clone $base)
            ->leftJoin('customers', 'customers.id', '=', 'order_slips.customer_id')
            ->orderByDesc('order_slips.os_date')
            ->orderByDesc('order_slips.id')
            ->select([
                'order_slip_items.id',
                'order_slips.id as order_slip_id',
                'order_slips.id',
                'order_slips.os_date',
                'order_slips.doc_status_id',
                'customers.name as customer_name',
                'order_slip_items.qty',
                'order_slip_items.uom',
                'order_slip_items.conversion',
                'order_slip_items.os_qty',
                'order_slip_items.os_conversion',
            ])
            ->selectRaw("{$bookedPieces} AS booked_pieces")
            ->paginate((int) $request->input('per_page', 50));

        $rows->getCollection()->transform(function ($row) {
            $row->setAttribute('doc_status_name', DocStatus::nameFor($row->doc_status_id));

            return $row;
        });

        return response()->json(array_merge($rows->toArray(), [
            'summary' => [
                'slip_count' => (int) $summary->slip_count,
                'total_booked_pieces' => (float) $summary->total_booked_pieces,
            ],
        ]));
    }

    /**
     * Item ledger — per-item movement drill-down over item_histories (legacy
     * ITMHIST plus live post rows from ItemHistoryWriter). Paginated newest-first
     * with optional date / movement-type / location filters, and a summary panel
     * (total in/out + current per-location balance). Backs the items/[id] Ledger tab.
     */
    public function ledger(int $id, Request $request): JsonResponse
    {
        $item = Item::findOrFail($id);

        $base = ItemHistory::query()->where('item_id', $item->id);

        if ($from = $request->input('from')) {
            $base->whereDate('transaction_date', '>=', $from);
        }
        if ($to = $request->input('to')) {
            $base->whereDate('transaction_date', '<=', $to);
        }
        if ($request->filled('movement_type_id')) {
            $base->where('movement_type_id', (int) $request->input('movement_type_id'));
        }
        if ($request->filled('location')) {
            $base->where('location_1', $request->input('location'));
        }

        $inPieces = "CASE WHEN sign <> '-' THEN COALESCE(qty,0) * COALESCE(conversion,1) ELSE 0 END";
        $outPieces = "CASE WHEN sign = '-' THEN COALESCE(qty,0) * COALESCE(conversion,1) ELSE 0 END";

        $summary = (clone $base)->selectRaw(
            'COUNT(*) AS movement_count, '
            ."COALESCE(SUM({$inPieces}), 0) AS total_in, "
            ."COALESCE(SUM({$outPieces}), 0) AS total_out"
        )->first();

        $signedQty = "CASE WHEN item_histories.sign = '-' THEN -1 ELSE 1 END"
            .' * COALESCE(item_histories.qty,0) * COALESCE(item_histories.conversion,1)';

        $rows = (clone $base)
            ->leftJoin('movement_types', 'movement_types.id', '=', 'item_histories.movement_type_id')
            ->orderByDesc('item_histories.transaction_date')
            ->orderByDesc('item_histories.control_no')
            ->orderByDesc('item_histories.id')
            ->select([
                'item_histories.id',
                'item_histories.transaction_date',
                'item_histories.doc_date',
                'item_histories.movement_type_id',
                'movement_types.name as movement_type_name',
                'item_histories.transaction_description',
                'item_histories.doc_no',
                'item_histories.qty',
                'item_histories.uom',
                'item_histories.conversion',
                'item_histories.sign',
                'item_histories.begin_inventory',
                'item_histories.end_inventory',
                'item_histories.location_1',
                'item_histories.location_2',
                'item_histories.item_cost',
                'item_histories.source_type',
                'item_histories.source_id',
            ])
            ->selectRaw("{$signedQty} AS signed_qty")
            ->paginate((int) $request->input('per_page', 50));

        // Stock On Hand and Ending Balance are the two panels legacy showed
        // beside the movement list: what is there now, and what was there at
        // the end of the period being looked at. They differ whenever the
        // ledger is filtered to a past date, which is the point of having both.
        $stock = ItemLedgerService::stockOnHand($item);
        $ending = ItemLedgerService::endingBalance($item, $to ?: null);

        return response()->json(array_merge($rows->toArray(), [
            'summary' => [
                'movement_count' => (int) $summary->movement_count,
                'total_in' => (float) $summary->total_in,
                'total_out' => (float) $summary->total_out,
                // Kept for callers that predate the panel: the sellable +
                // bad-order total, excluding BIN.
                'on_hand' => round($stock['stock_stockroom'] + $stock['stock_selling_area'] + $stock['stock_bad_order'], 2),
                ...$stock,
            ],
            'ending_balance' => $ending,
        ]));
    }

    /**
     * Sales Statistics (legacy ALEDGER) — sales and returns per channel over a
     * period with per-day averages. Backs the item detail's statistics panel;
     * the standalone costing reports answer the same question across items.
     */
    public function salesStatistics(int $id, Request $request): JsonResponse
    {
        $item = Item::findOrFail($id);
        [$from, $to] = $this->statisticsPeriod($request);

        return response()->json(ItemLedgerService::salesStatistics($item, $from, $to));
    }

    /**
     * Off-Take analysis (legacy ALEDGER) — weekly net movement in cases and
     * pieces with each week's share, plus the weekly and daily averages.
     */
    public function offTake(int $id, Request $request): JsonResponse
    {
        $item = Item::findOrFail($id);
        [$from, $to] = $this->statisticsPeriod($request);

        return response()->json(ItemLedgerService::offTake($item, $from, $to));
    }

    /**
     * Period for the statistics panels. Defaults to the trailing 12 weeks,
     * which is the span the off-take table is readable at; a reversed pair is
     * swapped rather than refused.
     *
     * @return array{0: CarbonImmutable, 1: CarbonImmutable}
     */
    private function statisticsPeriod(Request $request): array
    {
        $request->validate([
            'from' => ['nullable', 'date'],
            'to' => ['nullable', 'date'],
        ]);

        $to = CarbonImmutable::parse($request->input('to', now()->toDateString()))->startOfDay();
        $from = CarbonImmutable::parse($request->input('from', $to->subWeeks(12)->toDateString()))->startOfDay();

        return $from->gt($to) ? [$to, $from] : [$from, $to];
    }

    /**
     * Columns allowed for multi-value filtering via ?filter[column]=val1,val2
     */
    private function isFilterableColumn(string $column): bool
    {
        return in_array($column, [
            'department_id', 'classification_id', 'category_id', 'sub_category_id',
            'supplier_id', 'type', 'tag', 'taxable', 'inactive',
            'track_inventory', 'with_alias', 'with_serial', 'with_expiry',
            'senior_discount', 'multi_supplier',
        ]);
    }

    private function validationRules(bool $isUpdate = false, ?int $id = null): array
    {
        return [
            // Optional on create — CodeGeneratorService fills it in when omitted.
            'code' => [
                'sometimes', 'nullable',
                'string', 'max:15',
                $isUpdate ? "unique:items,code,{$id}" : 'unique:items,code',
            ],
            'alt_code' => ['nullable', 'string', 'max:15'],
            'description' => ['nullable', 'string', 'max:50'],
            'short_description' => ['nullable', 'string', 'max:35'],
            'lookup_code' => ['nullable', 'string', 'max:12'],
            'color' => ['nullable', 'string', 'max:3'],
            'size' => ['nullable', 'string', 'max:3'],
            'type' => ['nullable', 'in:A,B,C,O,1'],
            'tag' => ['nullable', 'in:I,C'],

            // Hierarchy
            'department_id' => ['nullable', 'exists:departments,id'],
            'classification_id' => ['nullable', 'exists:classifications,id'],
            'category_id' => ['nullable', 'exists:categories,id'],
            'sub_category_id' => ['nullable', 'exists:sub_categories,id'],
            'form' => ['nullable', 'string', 'max:1'],

            // Dimensions
            'volume' => ['nullable', 'numeric'],
            'volume_uom' => ['nullable', 'string', 'max:3'],
            'weight' => ['nullable', 'numeric'],
            'weight_uom' => ['nullable', 'string', 'max:3'],

            // Piece pricing
            'piece_barcode' => ['nullable', 'string', 'max:15'],
            'piece_price_1' => ['nullable', 'numeric'],
            'piece_price_2' => ['nullable', 'numeric'],
            'piece_price_3' => ['nullable', 'numeric'],
            'piece_price_4' => ['nullable', 'numeric'],
            'piece_price_5' => ['nullable', 'numeric'],
            'piece_price_6' => ['nullable', 'numeric'],
            'piece_price_7' => ['nullable', 'numeric'],

            // Case pricing
            'case_barcode' => ['nullable', 'string', 'max:15'],
            'case_conversion' => ['nullable', 'numeric', 'min:0'],
            'case_price_1' => ['nullable', 'numeric'],
            'case_price_2' => ['nullable', 'numeric'],
            'case_price_3' => ['nullable', 'numeric'],
            'case_price_4' => ['nullable', 'numeric'],
            'case_price_5' => ['nullable', 'numeric'],
            'case_price_6' => ['nullable', 'numeric'],
            'case_price_7' => ['nullable', 'numeric'],

            // Whole pricing
            'whole_barcode' => ['nullable', 'string', 'max:15'],
            'whole_conversion' => ['nullable', 'numeric', 'min:0'],
            'whole_price_1' => ['nullable', 'numeric'],
            'whole_price_2' => ['nullable', 'numeric'],
            'whole_price_3' => ['nullable', 'numeric'],
            'whole_price_4' => ['nullable', 'numeric'],
            'whole_price_5' => ['nullable', 'numeric'],
            'whole_price_6' => ['nullable', 'numeric'],
            'whole_price_7' => ['nullable', 'numeric'],

            // Extra prices
            'price_conversion_9' => ['nullable', 'numeric'],
            'price_10' => ['nullable', 'numeric'],
            'price_10_uom' => ['nullable', 'string', 'max:6'],
            'price_conversion_10' => ['nullable', 'numeric'],

            // Supplier & ordering
            'supplier_id' => ['nullable', 'exists:suppliers,id'],
            'order_minimum' => ['nullable', 'numeric'],
            'order_uom' => ['nullable', 'string', 'max:6'],
            'order_conversion' => ['nullable', 'numeric'],

            // Supplier costs
            'supplier_cost' => ['nullable', 'numeric'],
            'cost_discount' => ['nullable', 'numeric'],
            'cost_add' => ['nullable', 'numeric'],
            'cost_net' => ['nullable', 'numeric'],
            'unit_supplier_cost' => ['nullable', 'numeric'],
            'unit_cost_discount' => ['nullable', 'numeric'],
            'unit_cost_add' => ['nullable', 'numeric'],
            'unit_cost_net' => ['nullable', 'numeric'],

            // Markups
            'markup_1' => ['nullable', 'numeric'],
            'markup_2' => ['nullable', 'numeric'],
            'markup_3' => ['nullable', 'numeric'],
            'markup_4' => ['nullable', 'numeric'],
            'markup_5' => ['nullable', 'numeric'],
            'markup_6' => ['nullable', 'numeric'],
            'markup_7' => ['nullable', 'numeric'],
            'markup_8' => ['nullable', 'numeric'],
            'markup_9' => ['nullable', 'numeric'],
            'markup_10' => ['nullable', 'numeric'],

            // Discounts
            'discount_1' => ['nullable', 'numeric'],
            'discount_2' => ['nullable', 'numeric'],
            'discount_3' => ['nullable', 'numeric'],
            'discount_4' => ['nullable', 'numeric'],
            'discount_5' => ['nullable', 'numeric'],
            'discount_amount' => ['nullable', 'numeric'],

            // Add-ons
            'addon_1' => ['nullable', 'numeric'],
            'addon_2' => ['nullable', 'numeric'],
            'addon_3' => ['nullable', 'numeric'],
            'addon_4' => ['nullable', 'numeric'],
            'addon_5' => ['nullable', 'numeric'],
            'addon_amount' => ['nullable', 'numeric'],

            // Stock (only reorder_point and stock_limit are user-editable)
            'stock_reorder_point' => ['nullable', 'numeric'],
            'stock_limit' => ['nullable', 'numeric'],

            // Flags
            'taxable' => ['nullable', 'boolean'],
            'inactive' => ['nullable', 'boolean'],
            'track_inventory' => ['nullable', 'boolean'],
            'with_alias' => ['nullable', 'boolean'],
            'with_serial' => ['nullable', 'boolean'],
            'with_expiry' => ['nullable', 'boolean'],
            'senior_discount' => ['nullable', 'boolean'],
            'multi_supplier' => ['nullable', 'boolean'],
        ];
    }
}
