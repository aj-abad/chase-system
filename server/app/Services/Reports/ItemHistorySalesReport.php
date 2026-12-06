<?php

namespace App\Services\Reports;

use Carbon\CarbonImmutable;
use Illuminate\Database\Query\Builder;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * Item-movement (ITMHIST) sales/off-take engine.
 *
 * Translates the legacy Clarion item-sales report family — CREPT001/002/003/004/005,
 * POSRE005/006/007/011, SREPT025/026/027 — all of which read `ITMHIST JOIN ITEMS`
 * filtered on `DOCDATE` + `TRTYPE`, grouped by supplier/department.
 *
 * Schema translation notes:
 *  - `ITMHIST.ITEMCODE = ITEMS.CODE` joins become FK joins (`item_histories.item_id`).
 *  - `ITMHIST.TRTYPE` is now `movement_type_id`; filter by `movement_types.code`.
 *  - `ITMHIST.DOCDATE` (Clarion int date) is a real DATE column now.
 *  - `item_histories.amount` is unpopulated, so the line value is computed as
 *    `qty * item_price` (cost via `item_cost`), as the legacy report did.
 *  - Direction: `sign` is a CHAR ('+' = inventory in, '-' = inventory out). From the
 *    off-take perspective a sale (sign '-') counts positive and a customer return
 *    (sign '+') counts negative, so net off-take = sales − returns.
 *
 * Off-take movement codes present in the migrated data: 206 (Sales Invoice),
 * 217 (Truck Sales Invoice), 207 (Customer Return). Legacy POS codes 98/99 and
 * code 218 have no rows in this dataset.
 */
class ItemHistorySalesReport
{
    /** Sales-invoice movement codes (goods sold). */
    public const SALES_CODES = ['206', '217'];

    /** Sales + customer-return codes — the off-take family (net = sales − returns). */
    public const OFFTAKE_CODES = ['206', '217', '207'];

    /** Net quantity from the off-take perspective (sales positive, returns negative). */
    private const QTY_EXPR = "sum(case when ih.sign = '-' then ih.qty else -ih.qty end)";

    /** Net sales value = Σ qty * item_price, signed for off-take. */
    private const SALES_EXPR = "sum(case when ih.sign = '-' then ih.qty * ih.item_price else -(ih.qty * ih.item_price) end)";

    /** Net cost value = Σ qty * item_cost, signed for off-take. */
    private const COST_EXPR = "sum(case when ih.sign = '-' then ih.qty * ih.item_cost else -(ih.qty * ih.item_cost) end)";

    /**
     * Item-master columns the report filters can scope on. `type` is the legacy
     * "Item Type" prompt; the rest are the merchandising hierarchy.
     *
     * @var list<string>
     */
    private const SCOPE_COLUMNS = [
        'supplier_id', 'department_id', 'classification_id',
        'category_id', 'sub_category_id', 'type',
    ];

    /**
     * Grouping dimensions for {@see aggregateQuery()}: key => [select aliases,
     * GROUP BY columns]. Mirrors {@see SalesInvoiceItemReport::DIMENSIONS} so
     * both aggregate families answer `group_by` the same way.
     *
     * @var array<string, array{select: array<string, string>, group: list<string>}>
     */
    private const DIMENSIONS = [
        'item' => [
            'select' => [
                'item_id' => 'i.id', 'item_code' => 'i.code', 'description' => 'i.description',
                'short_description' => 'i.short_description', 'order_uom' => 'i.order_uom',
                'order_conversion' => 'i.order_conversion', 'taxable' => 'i.taxable',
            ],
            'group' => ['i.id', 'i.code', 'i.description', 'i.short_description', 'i.order_uom', 'i.order_conversion', 'i.taxable'],
        ],
        'supplier' => [
            'select' => ['supplier_id' => 'i.supplier_id', 'supplier_name' => 's.name'],
            'group' => ['i.supplier_id', 's.name'],
        ],
        'department' => [
            'select' => ['department_id' => 'i.department_id', 'department_name' => 'd.name'],
            'group' => ['i.department_id', 'd.name'],
        ],
        'item_type' => [
            'select' => ['item_type' => 'i.type'],
            'group' => ['i.type'],
        ],
    ];

    /**
     * Base movement query: item_histories joined to items + masters, scoped by
     * period, movement codes, and optional item-master filters.
     *
     * @param  array{0: CarbonImmutable, 1: CarbonImmutable}  $range
     * @param  list<string>  $movementCodes
     * @param  array<string, mixed>  $scope  items columns from SCOPE_COLUMNS, plus the
     *                                       scalar `taxable` (VAT / non-VAT item filter)
     */
    public function baseQuery(array $range, array $movementCodes, array $scope = []): Builder
    {
        $query = DB::table('item_histories as ih')
            ->join('items as i', 'ih.item_id', '=', 'i.id')
            ->join('movement_types as mt', 'ih.movement_type_id', '=', 'mt.id')
            ->leftJoin('suppliers as s', 'i.supplier_id', '=', 's.id')
            ->leftJoin('departments as d', 'i.department_id', '=', 'd.id')
            ->whereBetween('ih.doc_date', [$range[0]->toDateString(), $range[1]->toDateString()])
            ->whereIn('mt.code', $movementCodes);

        foreach (self::SCOPE_COLUMNS as $col) {
            if (! empty($scope[$col])) {
                $query->whereIn("i.{$col}", (array) $scope[$col]);
            }
        }

        // Legacy's Tax Option prompt narrows the ITEM SET (VAT-registered items
        // vs not); it is not the same thing as hiding the VAT column, which is
        // what the `vat` display option does.
        if (array_key_exists('taxable', $scope) && $scope['taxable'] !== null) {
            $query->where('i.taxable', (bool) $scope['taxable']);
        }

        return $query;
    }

    /**
     * Aggregate net off-take per item, with supplier/department labels.
     *
     * @param  array{0: CarbonImmutable, 1: CarbonImmutable}  $range
     * @param  list<string>  $movementCodes
     * @param  array<string, list<int|string>>  $scope
     * @param  'supplier'|'sales'|'qty'|'description'  $order  supplier→dept→code (report body), a ranked total, or alphabetical
     * @return Collection<int, object>
     */
    public function aggregateByItem(array $range, array $movementCodes, array $scope = [], bool $withCost = false, string $order = 'supplier', ?int $limit = null): Collection
    {
        $query = $this->aggregateByItemQuery($range, $movementCodes, $scope, $withCost, $order);

        if ($limit !== null) {
            $query->limit($limit);
        }

        return $this->castOffTakeRows($query->get(), $withCost);
    }

    /**
     * The unlimited per-item aggregate query behind {@see aggregateByItem()} —
     * handed to the report builders so they can count, page and total it.
     *
     * @param  array{0: CarbonImmutable, 1: CarbonImmutable}  $range
     * @param  list<string>  $movementCodes
     * @param  array<string, list<int|string>>  $scope
     */
    public function aggregateByItemQuery(array $range, array $movementCodes, array $scope = [], bool $withCost = false, string $order = 'supplier'): Builder
    {
        $select = [
            'i.id as item_id',
            'i.code as item_code',
            'i.description',
            'i.short_description',
            'i.order_uom',
            'i.order_conversion',
            'i.taxable',
            'i.supplier_id',
            's.name as supplier_name',
            'i.department_id',
            'd.name as department_name',
            DB::raw(self::QTY_EXPR.' as qty'),
            DB::raw(self::SALES_EXPR.' as sales'),
        ];

        if ($withCost) {
            $select[] = DB::raw(self::COST_EXPR.' as cost');
            $select[] = DB::raw('('.self::SALES_EXPR.' - '.self::COST_EXPR.') as gross_profit');
        }

        $query = $this->baseQuery($range, $movementCodes, $scope)
            ->select($select)
            ->groupBy(
                'i.id', 'i.code', 'i.description', 'i.short_description',
                'i.order_uom', 'i.order_conversion', 'i.taxable',
                'i.supplier_id', 's.name', 'i.department_id', 'd.name',
            );

        $this->applyOrder($query, $order, fn ($q) => $q->orderBy('s.name')->orderBy('d.name')->orderBy('i.code'));

        return $query;
    }

    /**
     * Aggregate net off-take grouped by arbitrary dimensions - the general form
     * of {@see aggregateByItemQuery()}, which is this with dimensions ['item'].
     *
     * Grouping coarser than the item (by supplier, department or item type) is
     * what the legacy "Grouping" prompt did: same movements, fewer rows.
     *
     * @param  array{0: CarbonImmutable, 1: CarbonImmutable}  $range
     * @param  list<string>  $movementCodes
     * @param  list<string>  $dimensions  ordered keys from {@see DIMENSIONS}
     * @param  array<string, mixed>  $scope
     */
    public function aggregateQuery(
        array $range,
        array $movementCodes,
        array $dimensions,
        array $scope = [],
        bool $withCost = false,
        string $order = 'dimension',
    ): Builder {
        $dimensions = array_values(array_filter($dimensions, fn ($d) => isset(self::DIMENSIONS[$d])));
        if ($dimensions === []) {
            $dimensions = ['item'];
        }

        // Sorting alphabetically means sorting by i.description, which is only a
        // grouped column while the item is one of the dimensions. Asking for it
        // on a supplier/department/type rollup would put a bare column in ORDER
        // BY and Postgres would reject the whole query, so fall back to the
        // grouping's own order — the aggregate sorts stay valid either way.
        if ($order === 'description' && ! in_array('item', $dimensions, true)) {
            $order = 'dimension';
        }

        $select = [];
        $group = [];
        foreach ($dimensions as $dim) {
            foreach (self::DIMENSIONS[$dim]['select'] as $alias => $expr) {
                $select[] = "{$expr} as {$alias}";
            }
            $group = array_merge($group, self::DIMENSIONS[$dim]['group']);
        }

        // Supplier and department labels ride along on an item-level grouping so
        // the default report body can print them without asking for the extra
        // dimension; a coarser grouping cannot carry them.
        if ($dimensions === ['item']) {
            $select[] = 'i.supplier_id as supplier_id';
            $select[] = 's.name as supplier_name';
            $select[] = 'i.department_id as department_id';
            $select[] = 'd.name as department_name';
            $group = array_merge($group, ['i.supplier_id', 's.name', 'i.department_id', 'd.name']);
        }

        $select[] = DB::raw(self::QTY_EXPR.' as qty');
        $select[] = DB::raw(self::SALES_EXPR.' as sales');

        if ($withCost) {
            $select[] = DB::raw(self::COST_EXPR.' as cost');
            $select[] = DB::raw('('.self::SALES_EXPR.' - '.self::COST_EXPR.') as gross_profit');
        }

        $query = $this->baseQuery($range, $movementCodes, $scope)
            ->select($select)
            ->groupBy(array_values(array_unique($group)));

        $this->applyOrder($query, $order, function ($q) use ($dimensions) {
            foreach ($dimensions as $dim) {
                foreach (self::DIMENSIONS[$dim]['group'] as $col) {
                    $q->orderBy($col);
                }
            }
        });

        return $query;
    }

    /**
     * Shared sort resolution. `description` is the legacy alphabetical listing;
     * `sales`/`qty` are the ranked Top-N orders; anything else falls through to
     * the caller's natural order.
     */
    private function applyOrder(Builder $query, string $order, callable $natural): void
    {
        match ($order) {
            'sales' => $query->orderByRaw(self::SALES_EXPR.' desc'),
            'qty' => $query->orderByRaw(self::QTY_EXPR.' desc'),
            'description' => $query->orderBy('i.description'),
            default => $natural($query),
        };
    }

    /**
     * Cast the numeric aggregate columns (and derive margin %) on rows fetched
     * from {@see aggregateByItemQuery()}.
     *
     * @param  Collection<int, object>  $rows
     * @return Collection<int, object>
     */
    public function castOffTakeRows(Collection $rows, bool $withCost = false): Collection
    {
        return $rows->map(function (object $row) use ($withCost): object {
            $row->qty = (float) $row->qty;
            $row->sales = round((float) $row->sales, 2);
            if ($withCost) {
                $row->cost = round((float) $row->cost, 2);
                $row->gross_profit = round((float) $row->gross_profit, 2);
                $row->margin_pct = $row->sales != 0.0
                    ? round($row->gross_profit / $row->sales * 100, 2)
                    : 0.0;
            }

            return $row;
        });
    }

    /**
     * Raw movement-line listing (one row per ITMHIST entry) — the Tier-A CREPT004/005
     * shape: ITEMCODE, TRSTAT, DESCSHORT, TRTYPE, SUPPLIER, ORDUOM, ORDCONV, QTY,
     * IPRICE, SIGN. Used for off-take audit listings rather than aggregates.
     *
     * @param  array{0: CarbonImmutable, 1: CarbonImmutable}  $range
     * @param  list<string>  $movementCodes
     * @param  array<string, list<int|string>>  $scope
     * @return Collection<int, object>
     */
    public function movementLines(array $range, array $movementCodes, array $scope = [], int $limit = 5000): Collection
    {
        return $this->movementLinesQuery($range, $movementCodes, $scope)->limit($limit)->get();
    }

    /**
     * The unlimited movement-line query behind {@see movementLines()} — handed
     * to the report builders so they can count and page it themselves.
     *
     * @param  array{0: CarbonImmutable, 1: CarbonImmutable}  $range
     * @param  list<string>  $movementCodes
     * @param  array<string, list<int|string>>  $scope
     */
    public function movementLinesQuery(array $range, array $movementCodes, array $scope = []): Builder
    {
        return $this->baseQuery($range, $movementCodes, $scope)
            ->select([
                'ih.doc_date',
                'ih.doc_no',
                'i.code as item_code',
                'i.short_description',
                'ih.transaction_status',
                'mt.code as movement_code',
                'mt.name as movement_name',
                'i.supplier_id',
                's.name as supplier_name',
                'ih.uom',
                'ih.qty',
                'ih.item_price',
                'ih.sign',
                DB::raw("(case when ih.sign = '-' then ih.qty * ih.item_price else -(ih.qty * ih.item_price) end) as line_sales"),
            ])
            ->orderBy('ih.doc_date')
            ->orderBy('ih.doc_no');
    }
}
