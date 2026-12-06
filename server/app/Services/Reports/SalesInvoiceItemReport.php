<?php

namespace App\Services\Reports;

use App\Models\DiscountTag;
use Carbon\CarbonImmutable;
use Illuminate\Database\Query\Builder;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * Sales-invoice line (TSI2) reporting engine.
 *
 * Backs the bulk of the SREPTS family — every "@... SALES PER ..." report reads
 * `TSI1 JOIN TSI2` for POSTED invoices in a period, then aggregates the same line
 * metrics grouped by a different dimension (supplier / customer / salesman / item /
 * invoice / area). Rather than ~20 near-identical queries, this exposes one
 * parametric {@see aggregate()} over a dimension registry plus a raw {@see lines()}.
 *
 * Schema translation:
 *  - `TSI2` line table → `sales_invoice_items`; `TSI1` header → `sales_invoices`.
 *  - Line FK joins replace legacy code joins (`item_id`, `supplier_id`, `salesman_id`).
 *  - `DOCSTAT='POSTED'` → `doc_status_id` via the resolved POSTED id.
 *  - Net line value = `amount`; gross = `gross`; line cost = `net_cost`.
 *  - Supplier is attributed via the item master (`items.supplier_id`); salesman
 *    via the line (`sales_invoice_items.salesman_id`, legacy `TSI2.SCODE`) with
 *    the header as fallback. See the dimension map.
 *  - Area is reached through the customer (`customers.area_code` / `area_name`).
 */
class SalesInvoiceItemReport
{
    /**
     * Group-dimension registry: key => [select expressions, group-by columns].
     * Each select alias surfaces in the output row; group-by columns satisfy
     * Postgres' GROUP BY rules.
     *
     * @var array<string, array{select: array<string, string>, group: list<string>}>
     */
    private const DIMENSIONS = [
        // Supplier is taken from the item master (i.supplier_id): the legacy line
        // snapshot TSI2.SUPPCODE did not survive ETL (sales_invoice_items.supplier_id
        // is unpopulated), and the item's principal is the correct attribution anyway.
        'supplier' => [
            'select' => ['supplier_id' => 'i.supplier_id', 'supplier_name' => 's.name'],
            'group' => ['i.supplier_id', 's.name'],
        ],
        'customer' => [
            'select' => ['customer_id' => 'si.customer_id', 'customer_name' => 'c.name'],
            'group' => ['si.customer_id', 'c.name'],
        ],
        // Salesman lives on the LINE in legacy: TSI2.SCODE is filled on 99.9% of
        // lines, the header TSI1.SMANCODE on 120 invoices out of 893K. New-app
        // invoices carry both, so the line wins and the header is the fallback.
        'salesman' => [
            'select' => ['salesman_id' => self::SALESMAN, 'salesman_name' => 'sm.name'],
            'group' => [self::SALESMAN, 'sm.name'],
        ],
        'item' => [
            'select' => ['item_id' => 'sii.item_id', 'item_code' => 'i.code', 'description' => 'i.description'],
            'group' => ['sii.item_id', 'i.code', 'i.description'],
        ],
        'invoice' => [
            'select' => ['sales_invoice_id' => 'si.id', 'si_number' => 'si.si_number', 'doc_no' => 'si.id', 'doc_date' => 'si.doc_date'],
            'group' => ['si.id', 'si.si_number', 'si.id', 'si.doc_date'],
        ],
        'area' => [
            'select' => ['area_code' => 'c.area_code', 'area_name' => 'c.area_name'],
            'group' => ['c.area_code', 'c.area_name'],
        ],
        // Per-day rollup (Day-End / Day-End-Profit reports).
        'day' => [
            'select' => ['doc_date' => 'si.doc_date'],
            'group' => ['si.doc_date'],
        ],
    ];

    /** The line's salesman, falling back to the header's (see the dimension note). */
    private const SALESMAN = 'coalesce(sii.salesman_id, si.salesman_id)';

    /** Aggregate metric expressions, keyed by output alias. */
    private const METRICS = [
        'qty' => 'sum(sii.qty)',
        'gross' => 'sum(sii.gross)',
        'sales' => 'sum(sii.amount)',
        'discount' => 'sum(sii.discount_amount)',
        'vat' => 'sum(sii.vat)',
        'cost' => 'sum(sii.net_cost)',
        'gross_profit' => 'sum(sii.amount) - sum(sii.net_cost)',
        'invoice_count' => 'count(distinct si.id)',
        'line_count' => 'count(*)',
    ];

    /**
     * Base line query: invoice lines joined to header + masters, scoped to a period,
     * a document status, and optional master filters.
     *
     * @param  array{0: CarbonImmutable, 1: CarbonImmutable}  $range
     * @param  array<string, mixed>  $filters  supplier_id, customer_id, salesman_id, area_code, customer_group_id, department_id, category_id (each scalar or list); status (doc-status name, default POSTED)
     */
    public function baseQuery(array $range, array $filters = []): Builder
    {
        $status = $filters['status'] ?? 'POSTED';

        $query = DB::table('sales_invoice_items as sii')
            ->join('sales_invoices as si', 'sii.sales_invoice_id', '=', 'si.id')
            ->leftJoin('items as i', 'sii.item_id', '=', 'i.id')
            ->leftJoin('suppliers as s', 'i.supplier_id', '=', 's.id')
            ->leftJoin('customers as c', 'si.customer_id', '=', 'c.id')
            ->leftJoin('salesmen as sm', 'sm.id', '=', DB::raw(self::SALESMAN))
            ->whereBetween('si.doc_date', [$range[0]->toDateString(), $range[1]->toDateString()])
            ->whereNull('si.deleted_at');

        if ($status !== null && $status !== 'ALL') {
            $query->whereIn('si.doc_status_id', DB::table('doc_statuses')->where('name', $status)->pluck('id'));
        }

        $columnFor = [
            'supplier_id' => 'i.supplier_id',
            'customer_id' => 'si.customer_id',
            'salesman_id' => self::SALESMAN,
            'area_code' => 'c.area_code',
            'customer_group_id' => 'si.customer_group_id',
            'department_id' => 'i.department_id',
            'classification_id' => 'i.classification_id',
            'category_id' => 'i.category_id',
            'sub_category_id' => 'i.sub_category_id',
        ];

        foreach ($columnFor as $key => $column) {
            if (! empty($filters[$key])) {
                $query->whereIn(str_contains($column, '(') ? DB::raw($column) : $column, (array) $filters[$key]);
            }
        }

        // Discount charge-to (legacy DISCTAG). Kept out of $columnFor because
        // 'UNTAGGED' is not a plain id match. The label is resolved to ids
        // upstream in AppliesReportFilters::salesFilters().
        //
        // "Unattributed" has two flavours in the data: rows never tagged
        // (NULL) and rows carrying legacy '0' ("no tag chosen"). Both render
        // as "Untagged" in the Charge To column, so the filter must match both
        // — otherwise a row labelled Untagged would vanish when filtered on it.
        if (! empty($filters['discount_charge'])) {
            if ($filters['discount_charge'] === 'UNTAGGED') {
                $untagged = DiscountTag::idFor('0');
                $query->where(fn ($q) => $q
                    ->whereNull('sii.discount_tag_id')
                    ->orWhere('sii.discount_tag_id', $untagged));
            } else {
                $query->whereIn('sii.discount_tag_id', (array) $filters['discount_charge']);
            }
        }

        return $query;
    }

    /**
     * Aggregate line metrics grouped by one or more dimensions.
     *
     * @param  array{0: CarbonImmutable, 1: CarbonImmutable}  $range
     * @param  list<string>  $dimensions  ordered keys from {@see DIMENSIONS}
     * @param  array<string, mixed>  $filters
     * @param  'dimension'|'sales'|'gross_profit'  $order
     * @return Collection<int, object>
     */
    public function aggregate(array $range, array $dimensions, array $filters = [], string $order = 'dimension', ?int $limit = null): Collection
    {
        $query = $this->aggregateQuery($range, $dimensions, $filters, $order);

        if ($limit !== null) {
            $query->limit($limit);
        }

        return $this->castAggregateRows($query->get());
    }

    /**
     * The unlimited aggregate query behind {@see aggregate()} — handed to the
     * report builders so they can count, page and total it themselves.
     *
     * @param  array{0: CarbonImmutable, 1: CarbonImmutable}  $range
     * @param  list<string>  $dimensions
     * @param  array<string, mixed>  $filters
     */
    public function aggregateQuery(array $range, array $dimensions, array $filters = [], string $order = 'dimension'): Builder
    {
        $select = [];
        $group = [];

        foreach ($dimensions as $dim) {
            $spec = self::DIMENSIONS[$dim] ?? throw new \InvalidArgumentException("Unknown report dimension: {$dim}");
            foreach ($spec['select'] as $alias => $expr) {
                $select[] = "{$expr} as {$alias}";
            }
            $group = array_merge($group, $spec['group']);
        }

        foreach (self::METRICS as $alias => $expr) {
            $select[] = "{$expr} as {$alias}";
        }

        $query = $this->baseQuery($range, $filters)
            ->selectRaw(implode(', ', $select))
            ->groupByRaw(implode(', ', $group));

        match ($order) {
            'sales' => $query->orderByRaw(self::METRICS['sales'].' desc'),
            'gross_profit' => $query->orderByRaw('('.self::METRICS['gross_profit'].') desc'),
            'qty' => $query->orderByRaw(self::METRICS['qty'].' desc'),
            default => $query->orderByRaw(implode(', ', $group)),
        };

        return $query;
    }

    /**
     * Apply the numeric casts + margin derivation to aggregate rows fetched
     * from {@see aggregateQuery()}.
     *
     * @param  Collection<int, object>  $rows
     * @return Collection<int, object>
     */
    public function castAggregateRows(Collection $rows): Collection
    {
        return $rows->map($this->castMetrics(...));
    }

    /**
     * Raw per-line listing (SREPT036/038 "RAW DATA" reports) — one row per invoice
     * line with the discount breakdown intact.
     *
     * @param  array{0: CarbonImmutable, 1: CarbonImmutable}  $range
     * @param  array<string, mixed>  $filters
     * @return Collection<int, object>
     */
    public function lines(array $range, array $filters = [], int $limit = 10000): Collection
    {
        return $this->linesQuery($range, $filters)->limit($limit)->get();
    }

    /**
     * The unlimited per-line query behind {@see lines()} — handed to the report
     * builders so they can count and page it themselves.
     *
     * @param  array{0: CarbonImmutable, 1: CarbonImmutable}  $range
     * @param  array<string, mixed>  $filters
     */
    public function linesQuery(array $range, array $filters = []): Builder
    {
        return $this->baseQuery($range, $filters)
            ->leftJoin('discount_tags as dt', 'sii.discount_tag_id', '=', 'dt.id')
            ->select([
                'si.doc_date',
                'si.id as doc_no',
                'si.si_number',
                'si.customer_id',
                'c.name as customer_name',
                'i.supplier_id',
                's.name as supplier_name',
                DB::raw(self::SALESMAN.' as salesman_id'),
                'sm.name as salesman_name',
                'sii.item_id',
                'i.code as item_code',
                'sii.item_description',
                'sii.qty',
                'sii.uom',
                'sii.price',
                'sii.gross',
                'sii.amount as sales',
                'sii.discount_amount',
                'dt.name as discount_charge',
                'sii.discount_1', 'sii.discount_2', 'sii.discount_3', 'sii.discount_4', 'sii.discount_5',
                'sii.discount_additional',
                'sii.vat',
                'sii.net_cost as cost',
            ])
            ->orderBy('si.doc_date')
            ->orderBy('si.id')
            ->orderBy('sii.line_number');
    }

    /** Cast numeric aggregate columns to floats + derive margin %. */
    private function castMetrics(object $row): object
    {
        foreach (array_keys(self::METRICS) as $alias) {
            if (isset($row->{$alias})) {
                $row->{$alias} = in_array($alias, ['invoice_count', 'line_count'], true)
                    ? (int) $row->{$alias}
                    : round((float) $row->{$alias}, 2);
            }
        }

        if (isset($row->sales, $row->gross_profit)) {
            $row->margin_pct = $row->sales != 0.0 ? round($row->gross_profit / $row->sales * 100, 2) : 0.0;
        }

        return $row;
    }
}
