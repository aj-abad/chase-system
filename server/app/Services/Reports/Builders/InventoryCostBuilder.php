<?php

namespace App\Services\Reports\Builders;

use App\Services\Reports\Builders\Concerns\AppliesReportFilters;
use App\Services\Reports\Builders\Concerns\PagesReportRows;
use Illuminate\Support\Facades\DB;

/**
 * IREPT001 — Inventory Cost: on-hand qty × cost per item (summed across locations,
 * or a single `location`), with a `stocks` sign filter applied via HAVING.
 */
class InventoryCostBuilder implements ReportBuilder
{
    use AppliesReportFilters;
    use PagesReportRows;

    public function build(array $definition, array $filters): array
    {
        $stockExpr = 'sum(coalesce(sl.stocks, 0))';

        $q = DB::table('items as i')
            ->leftJoin('stock_locations as sl', 'sl.legacy_item_code', '=', 'i.code')
            ->leftJoin('departments as d', 'i.department_id', '=', 'd.id')
            ->leftJoin('suppliers as s', 'i.supplier_id', '=', 's.id');

        if (! empty($filters['location'])) {
            $q->where('sl.legacy_location', $filters['location']);
        }
        if (! empty($filters['supplier_id'])) {
            $q->whereIn('i.supplier_id', (array) $filters['supplier_id']);
        }
        if (! empty($filters['department_id'])) {
            $q->whereIn('i.department_id', (array) $filters['department_id']);
        }

        $q->select('i.id', 'i.code as item_code', 'i.description', 'i.order_uom',
            'i.department_id', 'd.name as department_name', 'i.supplier_id', 's.name as supplier_name',
            'i.supplier_cost', 'i.cost_net')
            ->selectRaw("{$stockExpr} as stocks")
            ->selectRaw("round(({$stockExpr} * coalesce(i.supplier_cost, 0))::numeric, 2) as total_cost")
            ->groupBy('i.id', 'i.code', 'i.description', 'i.order_uom', 'i.department_id', 'd.name', 'i.supplier_id', 's.name', 'i.supplier_cost', 'i.cost_net');

        $clause = $this->stockSignClause($stockExpr, $filters['stocks'] ?? 'nonzero');
        if ($clause !== null) {
            $q->havingRaw($clause);
        }

        $q->orderBy('s.name')->orderBy('i.code');

        $paged = $this->pageRows($q, $definition, $filters, $this->rowCap($filters, $definition['params'] ?? [], 20000));

        return ['rows' => $paged['rows'], 'meta' => $paged['meta'] + ['location' => $filters['location'] ?? null]];
    }
}
