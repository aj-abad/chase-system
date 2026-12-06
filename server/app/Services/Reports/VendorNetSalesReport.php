<?php

namespace App\Services\Reports;

use Carbon\CarbonImmutable;
use Illuminate\Database\Query\Builder;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * Vendor net-sales engine — the "SALES PER VENDOR BY ..." family the SME runs
 * from the old DMIS Reports program, and the four "Chase" reports the legacy RMS
 * ported from it (SREPT039–042): sales invoice lines MINUS credit-memo lines,
 * the returns split into B.O. (bad order) and GS (good stock), grouped by any
 * of vendor / area / channel / coverage / salesman / customer / SKU.
 *
 * Every report in the family is the same two-sided query:
 *
 *   sales side    `sales_invoice_items JOIN sales_invoices` (TSI2/TSI1), POSTED,
 *                 period on the invoice date — NETAMOUNT = Σ line amount;
 *   returns side  `credit_memo_items JOIN credit_memos` (TCM2/TCM1), POSTED,
 *                 period on the memo date — BO = Σ amount where return_type is
 *                 'B.O.', GS = everything else (GOOD, and the 102 LOOSE lines
 *                 legacy ever wrote);
 *   net           SALES AMOUNT = NETAMOUNT − BO − GS.
 *
 * Both sides are grouped by the same dimension keys and UNION ALLed, then
 * re-aggregated, so a customer with only returns still gets a row (negative
 * net), exactly as the printed samples show.
 *
 * Attribution follows the legacy fields, verified against the SQL Server copy:
 *  - vendor    the line's supplier snapshot (TSI2.SUPPCODE, filled on 99.999% of
 *              lines), falling back to the item master;
 *  - salesman  the LINE (TSI2.SCODE / TCM2.SCODE) first — the header SMANCODE is
 *              filled on 120 invoices out of 893K — then the header;
 *  - channel   the customer's type (CUSTOMER.CUSTTYPE → customer_types);
 *  - coverage  the customer's group (CUSTOMER.CUSTGRP → customer_groups) from the
 *              master: the invoice-time snapshot is blank on 40% of invoices;
 *  - area      the customer's area (CUSTOMER.AREA);
 *  - packing   ITEMS.CSCONV → items.case_conversion.
 */
class VendorNetSalesReport
{
    /**
     * Dimension registry. Each dimension has a key alias (what sections and
     * filters match on), a label alias, the select expressions per side, the
     * columns that present it, and the aliases it orders by. `sides` restricts
     * document-level dimensions to the side that has the document.
     *
     * @var array<string, array{key: string, label: string, sales?: array<string, string>, returns?: array<string, string>, columns: list<array<string, mixed>>, order: list<string>, sides: list<string>}>
     */
    public const DIMENSIONS = [
        'supplier' => [
            'key' => 'supplier_id', 'label' => 'supplier_name',
            'sales' => ['supplier_id' => 'coalesce(sii.supplier_id, i.supplier_id)', 'supplier_name' => 's.name'],
            'returns' => ['supplier_id' => 'coalesce(cmi.supplier_id, i.supplier_id)', 'supplier_name' => 's.name'],
            'columns' => [['key' => 'supplier_name', 'label' => 'Vendor', 'width' => '26ch']],
            'order' => ['supplier_name'],
            'sides' => ['sales', 'returns'],
        ],
        // The customer's area is the free-text CUSTOMER.AREA (180 spellings; the
        // AREACODE column is empty), so the text is the key, as legacy grouped it.
        'area' => [
            'key' => 'area_name', 'label' => 'area_name',
            'sales' => ['area_name' => 'c.area_name'],
            'returns' => ['area_name' => 'c.area_name'],
            'columns' => [['key' => 'area_name', 'label' => 'Area', 'width' => '22ch']],
            'order' => ['area_name'],
            'sides' => ['sales', 'returns'],
        ],
        'channel' => [
            'key' => 'customer_type_id', 'label' => 'channel_name',
            'sales' => ['customer_type_id' => 'c.customer_type_id', 'channel_name' => 'ct.name'],
            'returns' => ['customer_type_id' => 'c.customer_type_id', 'channel_name' => 'ct.name'],
            'columns' => [['key' => 'channel_name', 'label' => 'Channel', 'width' => '22ch']],
            'order' => ['channel_name'],
            'sides' => ['sales', 'returns'],
        ],
        'coverage' => [
            'key' => 'customer_group_id', 'label' => 'coverage_name',
            'sales' => ['customer_group_id' => 'c.customer_group_id', 'coverage_name' => 'cg.name'],
            'returns' => ['customer_group_id' => 'c.customer_group_id', 'coverage_name' => 'cg.name'],
            'columns' => [['key' => 'coverage_name', 'label' => 'Coverage', 'width' => '18ch']],
            'order' => ['coverage_name'],
            'sides' => ['sales', 'returns'],
        ],
        'salesman' => [
            'key' => 'salesman_id', 'label' => 'salesman_name',
            'sales' => ['salesman_id' => 'coalesce(sii.salesman_id, si.salesman_id)', 'salesman_name' => 'sm.name'],
            'returns' => ['salesman_id' => 'coalesce(cmi.salesman_id, cm.salesman_id)', 'salesman_name' => 'sm.name'],
            'columns' => [['key' => 'salesman_name', 'label' => 'Salesman', 'width' => '22ch']],
            'order' => ['salesman_name'],
            'sides' => ['sales', 'returns'],
        ],
        'customer' => [
            'key' => 'customer_id', 'label' => 'customer_name',
            'sales' => ['customer_id' => 'si.customer_id', 'customer_name' => 'c.name'],
            'returns' => ['customer_id' => 'cm.customer_id', 'customer_name' => 'c.name'],
            'columns' => [['key' => 'customer_name', 'label' => 'Customer', 'width' => '28ch']],
            'order' => ['customer_name'],
            'sides' => ['sales', 'returns'],
        ],
        'item' => [
            'key' => 'item_id', 'label' => 'description',
            'sales' => ['item_id' => 'sii.item_id', 'item_code' => 'i.code', 'description' => 'i.description', 'packing' => 'i.case_conversion'],
            'returns' => ['item_id' => 'cmi.item_id', 'item_code' => 'i.code', 'description' => 'i.description', 'packing' => 'i.case_conversion'],
            'columns' => [
                ['key' => 'item_code', 'label' => 'Item', 'format' => 'mono'],
                ['key' => 'description', 'label' => 'Description', 'width' => '30ch'],
                ['key' => 'packing', 'label' => 'Pckng', 'format' => 'number'],
            ],
            'order' => ['description'],
            'sides' => ['sales', 'returns'],
        ],
        // One row per invoice — the sales side only (the transaction log).
        'invoice' => [
            'key' => 'doc_no', 'label' => 'doc_no',
            'sales' => ['doc_no' => 'si.id', 'doc_date' => 'si.doc_date', 'si_number' => 'si.si_number', 'customer_name' => 'c.name'],
            'columns' => [
                ['key' => 'doc_date', 'label' => 'Date', 'format' => 'date'],
                ['key' => 'doc_no', 'label' => 'SLS #'],
                ['key' => 'customer_name', 'label' => 'Customer', 'width' => '28ch'],
            ],
            'order' => ['doc_date', 'doc_no'],
            'sides' => ['sales'],
        ],
        // One row per credit memo — the returns side only (the CM BO/GS tracer).
        'memo' => [
            'key' => 'doc_no', 'label' => 'doc_no',
            'returns' => ['doc_no' => 'cm.id', 'doc_date' => 'cm.cm_date', 'si_number' => 'cm.si_number', 'nature' => 'cm.doc_type', 'customer_name' => 'c.name'],
            'columns' => [
                ['key' => 'doc_date', 'label' => 'Date', 'format' => 'date'],
                ['key' => 'doc_no', 'label' => 'CM #'],
                ['key' => 'si_number', 'label' => 'Document'],
                ['key' => 'nature', 'label' => 'Nature'],
                ['key' => 'customer_name', 'label' => 'Customer', 'width' => '28ch'],
            ],
            'order' => ['doc_date', 'doc_no'],
            'sides' => ['returns'],
        ],
    ];

    /** Sales-side inner metrics (the returns side emits the matching zeros). */
    private const SALES_METRICS = [
        'sales_qty' => 'sum(sii.qty)',
        'sales_pcs' => 'sum(sii.qty * coalesce(nullif(sii.conversion, 0), 1))',
        'ret_qty_bo' => '0::numeric',
        'ret_qty_gs' => '0::numeric',
        'ret_pcs' => '0::numeric',
        'sales' => 'sum(sii.amount)',
        'ret_bo' => '0::numeric',
        'ret_gs' => '0::numeric',
        'invoice_count' => 'count(distinct si.id)',
        'memo_count' => '0::bigint',
    ];

    /** Returns-side inner metrics: B.O. is the bad-order return type; everything else is good stock. */
    private const RETURNS_METRICS = [
        'sales_qty' => '0::numeric',
        'sales_pcs' => '0::numeric',
        'ret_qty_bo' => "sum(case when cmi.return_type = 'B.O.' then cmi.qty else 0 end)",
        'ret_qty_gs' => "sum(case when cmi.return_type = 'B.O.' then 0 else cmi.qty end)",
        'ret_pcs' => 'sum(cmi.qty * coalesce(nullif(cmi.conversion, 0), 1))',
        'sales' => '0::numeric',
        'ret_bo' => "sum(case when cmi.return_type = 'B.O.' then cmi.amount else 0 end)",
        'ret_gs' => "sum(case when cmi.return_type = 'B.O.' then 0 else cmi.amount end)",
        'invoice_count' => '0::bigint',
        'memo_count' => 'count(distinct cm.id)',
    ];

    /** Outer (re-aggregated) metrics, keyed by output alias. */
    public const METRICS = [
        'sales_qty' => 'sum(u.sales_qty)',
        'ret_qty_bo' => 'sum(u.ret_qty_bo)',
        'ret_qty_gs' => 'sum(u.ret_qty_gs)',
        'net_qty' => 'sum(u.sales_qty) - sum(u.ret_qty_bo) - sum(u.ret_qty_gs)',
        'sales_pcs' => 'sum(u.sales_pcs)',
        'net_pcs' => 'sum(u.sales_pcs) - sum(u.ret_pcs)',
        'sales' => 'sum(u.sales)',
        'ret_bo' => 'sum(u.ret_bo)',
        'ret_gs' => 'sum(u.ret_gs)',
        'ret_total' => 'sum(u.ret_bo) + sum(u.ret_gs)',
        'net' => 'sum(u.sales) - sum(u.ret_bo) - sum(u.ret_gs)',
        'invoice_count' => 'sum(u.invoice_count)',
        'memo_count' => 'sum(u.memo_count)',
    ];

    /** Filter key => key expression per side. */
    private const FILTER_COLUMNS = [
        'supplier_id' => ['sales' => 'coalesce(sii.supplier_id, i.supplier_id)', 'returns' => 'coalesce(cmi.supplier_id, i.supplier_id)'],
        'salesman_id' => ['sales' => 'coalesce(sii.salesman_id, si.salesman_id)', 'returns' => 'coalesce(cmi.salesman_id, cm.salesman_id)'],
        'customer_id' => ['sales' => 'si.customer_id', 'returns' => 'cm.customer_id'],
        'customer_type_id' => ['sales' => 'c.customer_type_id', 'returns' => 'c.customer_type_id'],
        'customer_group_id' => ['sales' => 'c.customer_group_id', 'returns' => 'c.customer_group_id'],
        'item_id' => ['sales' => 'sii.item_id', 'returns' => 'cmi.item_id'],
        'department_id' => ['sales' => 'i.department_id', 'returns' => 'i.department_id'],
        'category_id' => ['sales' => 'i.category_id', 'returns' => 'i.category_id'],
        // Nature of the return (B.O. / GOOD / LOOSE) — returns side only.
        'doc_type' => ['returns' => 'cm.doc_type'],
    ];

    /**
     * The sides a run reads: the requested side, narrowed to what every
     * dimension supports (invoice → sales only, memo → returns only).
     *
     * @param  list<string>  $dimensions
     * @return list<string>
     */
    public function sidesFor(array $dimensions, string $side = 'both'): array
    {
        $sides = $side === 'both' ? ['sales', 'returns'] : [$side];
        foreach ($dimensions as $dim) {
            $spec = self::DIMENSIONS[$dim] ?? throw new \InvalidArgumentException("Unknown net-sales dimension: {$dim}");
            $sides = array_values(array_intersect($sides, $spec['sides']));
        }

        return $sides;
    }

    /**
     * Aggregate query grouped by the dimensions: both sides UNION ALLed and
     * re-summed, one row per dimension combination.
     *
     * @param  array{0: CarbonImmutable, 1: CarbonImmutable}  $range
     * @param  list<string>  $dimensions
     * @param  array<string, mixed>  $filters  see FILTER_COLUMNS, plus area (contains), status, max_qty / max_amount (HAVING on net qty / net), restrict (dimension => key values)
     * @param  'dimension'|'sales'|'net'|'qty'  $order
     */
    public function aggregateQuery(array $range, array $dimensions, array $filters = [], string $order = 'dimension', string $side = 'both'): Builder
    {
        $sides = $this->sidesFor($dimensions, $side);
        if ($sides === []) {
            throw new \InvalidArgumentException('No side can serve the requested dimensions: '.implode(',', $dimensions));
        }

        $aliases = $this->dimensionAliases($dimensions);
        $union = null;
        foreach ($sides as $s) {
            $inner = $this->sideQuery($s, $range, $filters);
            $dimSelects = $this->dimensionSelects($dimensions, $s);
            $select = [];
            foreach ($dimSelects as $alias => $expr) {
                $select[] = "{$expr} as {$alias}";
            }
            foreach ($s === 'sales' ? self::SALES_METRICS : self::RETURNS_METRICS as $alias => $expr) {
                $select[] = "{$expr} as {$alias}";
            }
            $inner->selectRaw(implode(', ', $select));
            if ($dimSelects !== []) {
                $inner->groupByRaw(implode(', ', array_values($dimSelects)));
            }
            $union = $union === null ? $inner : $union->unionAll($inner);
        }

        $select = array_map(fn ($a) => "u.{$a}", $aliases);
        foreach (self::METRICS as $alias => $expr) {
            $select[] = "{$expr} as {$alias}";
        }

        $query = DB::query()->fromSub($union, 'u')->selectRaw(implode(', ', $select));
        if ($aliases !== []) {
            $query->groupByRaw(implode(', ', array_map(fn ($a) => "u.{$a}", $aliases)));
        }

        // Slow-moving threshold: keep rows whose net quantity / net amount is at
        // most the given figure (the DMIS dialog's Quantity / Amount boxes).
        if (isset($filters['max_qty']) && $filters['max_qty'] !== '') {
            $query->havingRaw('('.self::METRICS['net_qty'].') <= ?', [(float) $filters['max_qty']]);
        }
        if (isset($filters['max_amount']) && $filters['max_amount'] !== '') {
            $query->havingRaw('('.self::METRICS['net'].') <= ?', [(float) $filters['max_amount']]);
        }

        match ($order) {
            'sales' => $query->orderByRaw(self::METRICS['sales'].' desc'),
            'net' => $query->orderByRaw('('.self::METRICS['net'].') desc'),
            'qty' => $query->orderByRaw('('.self::METRICS['net_qty'].') desc'),
            default => $this->orderByDimensions($query, $dimensions),
        };

        return $query;
    }

    /**
     * Line listing — one row per invoice / memo line, returns negated when
     * mixed with sales — for the transaction-log style reports. Carries every dimension key and label so
     * the rows can be sectioned by any of them.
     *
     * @param  array{0: CarbonImmutable, 1: CarbonImmutable}  $range
     * @param  list<string>  $orderDimensions  dimensions to order by before document order
     */
    public function linesQuery(array $range, array $filters = [], array $orderDimensions = [], string $side = 'both'): Builder
    {
        $sides = $this->sidesFor($orderDimensions, $side);

        $common = ['supplier', 'area', 'channel', 'coverage', 'salesman', 'customer'];
        // Returns are negated only when they sit among sales lines; a
        // returns-only listing reads as the positive amounts the memos carry.
        $sign = count($sides) > 1 ? '-' : '';
        $union = null;
        foreach ($sides as $s) {
            $inner = $this->sideQuery($s, $range, $filters);
            $select = [];
            foreach ($this->dimensionSelects($common, $s) as $alias => $expr) {
                $select[] = "{$expr} as {$alias}";
            }
            if ($s === 'sales') {
                $select = array_merge($select, [
                    "'SI'::varchar as doc_type",
                    'si.doc_date as doc_date',
                    'si.id as doc_no',
                    'si.si_number as si_number',
                    'sii.line_number as line_number',
                    'sii.item_id as item_id',
                    'i.code as item_code',
                    'coalesce(sii.item_description, i.description) as description',
                    'i.case_conversion as packing',
                    'sii.uom as uom',
                    'sii.qty as qty',
                    'sii.amount as amount',
                    'null::varchar as return_type',
                ]);
            } else {
                $select = array_merge($select, [
                    "'CM'::varchar as doc_type",
                    'cm.cm_date as doc_date',
                    'cm.id as doc_no',
                    'cm.si_number as si_number',
                    'cmi.line_number as line_number',
                    'cmi.item_id as item_id',
                    'i.code as item_code',
                    'coalesce(cmi.item_description, i.description) as description',
                    'i.case_conversion as packing',
                    'cmi.uom as uom',
                    "{$sign}cmi.qty as qty",
                    "{$sign}cmi.amount as amount",
                    'cmi.return_type::varchar as return_type',
                ]);
            }
            $inner->selectRaw(implode(', ', $select));
            $union = $union === null ? $inner : $union->unionAll($inner);
        }

        $query = DB::query()->fromSub($union, 'u')->select('u.*');
        $order = [];
        foreach ($orderDimensions as $dim) {
            foreach (self::DIMENSIONS[$dim]['order'] as $alias) {
                $order[] = "u.{$alias} nulls first";
            }
            $order[] = 'u.'.self::DIMENSIONS[$dim]['key'];
        }
        $query->orderByRaw(implode(', ', array_merge($order, ['u.doc_date', 'u.doc_no', 'u.line_number'])));

        return $query;
    }

    /**
     * One side's base query: lines joined to header and masters, scoped to the
     * period, status and master filters.
     */
    private function sideQuery(string $side, array $range, array $filters): Builder
    {
        $status = $filters['status'] ?? 'POSTED';
        $from = $range[0]->toDateString();
        $to = $range[1]->toDateString();

        if ($side === 'sales') {
            $q = DB::table('sales_invoice_items as sii')
                ->join('sales_invoices as si', 'sii.sales_invoice_id', '=', 'si.id')
                ->leftJoin('items as i', 'sii.item_id', '=', 'i.id')
                ->leftJoin('suppliers as s', 's.id', '=', DB::raw('coalesce(sii.supplier_id, i.supplier_id)'))
                ->leftJoin('customers as c', 'si.customer_id', '=', 'c.id')
                ->leftJoin('salesmen as sm', 'sm.id', '=', DB::raw('coalesce(sii.salesman_id, si.salesman_id)'))
                ->whereBetween('si.doc_date', [$from, $to])
                ->whereNull('si.deleted_at');
            $statusColumn = 'si.doc_status_id';
        } else {
            $q = DB::table('credit_memo_items as cmi')
                ->join('credit_memos as cm', 'cmi.credit_memo_id', '=', 'cm.id')
                ->leftJoin('items as i', 'cmi.item_id', '=', 'i.id')
                ->leftJoin('suppliers as s', 's.id', '=', DB::raw('coalesce(cmi.supplier_id, i.supplier_id)'))
                ->leftJoin('customers as c', 'cm.customer_id', '=', 'c.id')
                ->leftJoin('salesmen as sm', 'sm.id', '=', DB::raw('coalesce(cmi.salesman_id, cm.salesman_id)'))
                ->whereBetween('cm.cm_date', [$from, $to])
                ->whereNull('cm.deleted_at');
            $statusColumn = 'cm.doc_status_id';
        }

        $q->leftJoin('customer_types as ct', 'c.customer_type_id', '=', 'ct.id')
            ->leftJoin('customer_groups as cg', 'c.customer_group_id', '=', 'cg.id');

        if ($status !== null && $status !== 'ALL') {
            $q->whereIn($statusColumn, DB::table('doc_statuses')->where('name', $status)->pluck('id'));
        }

        foreach (self::FILTER_COLUMNS as $key => $columns) {
            if (empty($filters[$key]) || ! isset($columns[$side])) {
                continue;
            }
            $q->whereIn(DB::raw($columns[$side]), (array) $filters[$key]);
        }

        // Area is free text on the customer, so it is a contains-match.
        if (! empty($filters['area'])) {
            $q->where('c.area_name', 'ilike', '%'.trim((string) $filters['area']).'%');
        }

        // Section subtotals for one page: narrow to the groups on it.
        foreach ($filters['restrict'] ?? [] as $dim => $values) {
            $spec = self::DIMENSIONS[$dim] ?? null;
            if ($spec === null || ! isset($spec[$side])) {
                continue;
            }
            $expr = $spec[$side][$spec['key']];
            $values = (array) $values;
            $hasNull = in_array(null, $values, true) || in_array('', $values, true);
            $values = array_values(array_filter($values, fn ($v) => $v !== null && $v !== ''));
            $q->where(function ($w) use ($expr, $values, $hasNull) {
                if ($values !== []) {
                    $w->whereIn(DB::raw($expr), $values);
                }
                if ($hasNull) {
                    $w->orWhereNull(DB::raw($expr));
                }
                if ($values === [] && ! $hasNull) {
                    $w->whereRaw('1 = 0');
                }
            });
        }

        return $q;
    }

    /**
     * Alias => expression for one side, first dimension wins on a shared alias
     * (customer + memo both carry customer_name).
     *
     * @return array<string, string>
     */
    private function dimensionSelects(array $dimensions, string $side): array
    {
        $selects = [];
        foreach ($dimensions as $dim) {
            foreach (self::DIMENSIONS[$dim][$side] ?? [] as $alias => $expr) {
                $selects[$alias] ??= $expr;
            }
        }

        return $selects;
    }

    /** @return list<string> every select alias the dimensions produce, in order */
    public function dimensionAliases(array $dimensions): array
    {
        $aliases = [];
        foreach ($dimensions as $dim) {
            $spec = self::DIMENSIONS[$dim];
            $side = isset($spec['sales']) ? 'sales' : 'returns';
            foreach (array_keys($spec[$side]) as $alias) {
                if (! in_array($alias, $aliases, true)) {
                    $aliases[] = $alias;
                }
            }
        }

        return $aliases;
    }

    private function orderByDimensions(Builder $query, array $dimensions): void
    {
        $order = [];
        foreach ($dimensions as $dim) {
            foreach (self::DIMENSIONS[$dim]['order'] as $alias) {
                $order[] = "u.{$alias} nulls first";
            }
            $order[] = 'u.'.self::DIMENSIONS[$dim]['key'];
        }
        if ($order !== []) {
            $query->orderByRaw(implode(', ', $order));
        }
    }

    /**
     * Numeric casts on aggregate rows.
     *
     * @param  Collection<int, object>  $rows
     * @return Collection<int, object>
     */
    public function castRows(Collection $rows): Collection
    {
        return $rows->map(function (object $row) {
            foreach (array_keys(self::METRICS) as $key) {
                if (property_exists($row, $key)) {
                    $row->{$key} = round((float) $row->{$key}, 2);
                }
            }
            if (property_exists($row, 'packing')) {
                $row->packing = $row->packing === null ? null : (float) $row->packing;
            }

            return $row;
        });
    }
}
