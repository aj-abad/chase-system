<?php

namespace App\Services\Reports\Builders;

use App\Services\Reports\Builders\Concerns\AppliesReportFilters;
use App\Services\Reports\Builders\Concerns\PagesReportRows;
use Illuminate\Support\Facades\DB;

/**
 * Inventory Summary (IREPT) — per item over a period: begin / in / out / end
 * quantities, from the ITMHIST (`item_histories`) movement ledger.
 *
 * `begin_inventory`/`end_inventory` are PER-LOCATION running balances (the chain
 * resets per `location_1`), so begin/end are computed per (item, location) and
 * summed to the item: for each location with movement in the period,
 *   begin = begin_inventory of the FIRST in-period row (the opening),
 *   end   = end_inventory of the LAST in-period row,
 *   in/out = signed movement sums in the period,
 * and begin + in - out = end holds by construction of the chain. See
 * docs/ghidra-analysis/coverage/ROADMAP.md (Inventory Summary diagnosis).
 *
 * Faithful to the legacy ledger — minor location-vs-master drift (e.g. a sale
 * posted after a physical-count reset) is shown, not reconciled away.
 */
class InventorySummaryBuilder implements ReportBuilder
{
    use AppliesReportFilters;
    use PagesReportRows;

    public function build(array $definition, array $filters): array
    {
        $p = $definition['params'] ?? [];
        [$from, $to] = $this->periodStrings($filters);
        $scope = $this->itemScope($filters);

        $pieces = 'ih.qty * COALESCE(ih.conversion, 1)';

        // Per (item, location): in/out sums + opening (first row) / closing
        // (last row) balances, ordered by the control_no chain.
        $perLocation = DB::table('item_histories as ih')
            ->join('items as i', 'ih.item_id', '=', 'i.id')
            ->whereBetween('ih.transaction_date', [$from, $to])
            ->groupBy('ih.item_id', 'ih.location_1')
            ->select('ih.item_id')
            ->selectRaw("SUM(CASE WHEN ih.sign = '-' THEN 0 ELSE {$pieces} END) as in_pc")
            ->selectRaw("SUM(CASE WHEN ih.sign = '-' THEN {$pieces} ELSE 0 END) as out_pc")
            ->selectRaw('(array_agg(ih.begin_inventory ORDER BY ih.control_no ASC))[1] as begin_inv')
            ->selectRaw('(array_agg(ih.end_inventory ORDER BY ih.control_no DESC))[1] as end_inv');

        foreach (['supplier_id', 'department_id', 'classification_id', 'category_id', 'sub_category_id'] as $col) {
            if (! empty($scope[$col])) {
                $perLocation->whereIn("i.{$col}", $scope[$col]);
            }
        }

        // Roll the per-location rows up to one row per item.
        $query = DB::query()
            ->fromSub($perLocation, 'p')
            ->join('items as i', 'i.id', '=', 'p.item_id')
            ->leftJoin('suppliers as s', 'i.supplier_id', '=', 's.id')
            ->groupBy('p.item_id', 'i.code', 'i.description', 's.name')
            ->select('i.code as item_code', 'i.description', 's.name as supplier_name')
            ->selectRaw('SUM(p.begin_inv) as begin_qty')
            ->selectRaw('SUM(p.in_pc) as in_qty')
            ->selectRaw('SUM(p.out_pc) as out_qty')
            ->selectRaw('SUM(p.end_inv) as end_qty')
            ->orderBy('i.code');

        // `adjustment` is derived per row below rather than selected, so the
        // report-wide total has to be restated over the columns that ARE
        // selected — the same identity, summed.
        $paged = $this->pageRows($query, $definition, $filters, $this->rowCap($filters, $p, 5000), [
            'adjustment' => 'sum(t."end_qty") - (sum(t."begin_qty") + sum(t."in_qty") - sum(t."out_qty"))',
        ]);

        $paged['rows'] = $paged['rows']->map(function (object $r): object {
            $r->begin_qty = (float) $r->begin_qty;
            $r->in_qty = (float) $r->in_qty;
            $r->out_qty = (float) $r->out_qty;
            $r->end_qty = (float) $r->end_qty;
            // Variance plug: physical-count resets (and other balance-setting
            // rows) move stock outside the in/out movement flow, so
            // begin + in - out won't always equal the stored end. Surface
            // that gap explicitly rather than hide it — the row always
            // reconciles as begin + in - out + adjustment = end.
            $r->adjustment = round($r->end_qty - ($r->begin_qty + $r->in_qty - $r->out_qty), 2);

            return $r;
        });

        return $paged;
    }
}
