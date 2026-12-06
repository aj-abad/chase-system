<?php

namespace App\Services\Reports\Builders;

use App\Services\Reports\Builders\Concerns\PagesReportRows;
use Illuminate\Support\Facades\DB;

/**
 * SYSRE002 — Customers Points (loyalty value cards + accrued points). The loyalty
 * tables exist but hold no rows in this dataset yet, so this typically returns empty.
 */
class CustomersPointsBuilder implements ReportBuilder
{
    use PagesReportRows;

    public function build(array $definition, array $filters): array
    {
        $points = DB::table('value_points')
            ->select('customer_value_card_id', DB::raw('sum(total_points) as accrued_points'))
            ->whereNull('deleted_at')
            ->groupBy('customer_value_card_id');

        $q = DB::table('customer_value_cards as vc')
            ->join('customers as c', 'vc.customer_id', '=', 'c.id')
            ->leftJoinSub($points, 'vp', 'vp.customer_value_card_id', '=', 'vc.id');

        if (! empty($filters['status'])) {
            $q->whereIn('vc.status', (array) $filters['status']);
        }

        $q->select(
            'c.id as customer_id', 'c.code as customer_code', 'c.name',
            'vc.card_number', 'vc.status', 'vc.enrolled_at', 'vc.total_earned', 'vc.total_claimed',
        )->selectRaw('(coalesce(vc.total_earned, 0) - coalesce(vc.total_claimed, 0)) as points_balance')
            ->selectRaw('coalesce(vp.accrued_points, 0) as accrued_points')
            ->orderBy('c.name');

        $paged = $this->pageRows($q, $definition, $filters, $this->rowCap($filters, $definition['params'] ?? [], 30000));

        if ($paged['meta']['total'] === 0) {
            $paged['meta']['note'] = 'Loyalty value-card tables hold no rows in this dataset yet.';
        }

        return $paged;
    }
}
