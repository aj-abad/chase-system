<?php

namespace App\Services\Reports\Builders;

use App\Services\Reports\Builders\Concerns\AppliesReportFilters;
use App\Services\Reports\Builders\Concerns\PagesReportRows;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;

/**
 * TREPT013 — Aging of A/R. Open POSTED invoices (balance > 0) bucketed by days
 * overdue against the `as_of_date` filter, summed per customer.
 */
class ArAgingBuilder implements ReportBuilder
{
    use AppliesReportFilters;
    use PagesReportRows;

    public function build(array $definition, array $filters): array
    {
        $asOf = ! empty($filters['as_of_date'])
            ? CarbonImmutable::parse($filters['as_of_date'])->toDateString()
            : CarbonImmutable::now()->toDateString();

        $overdue = "(date '{$asOf}' - coalesce(h.due_date, h.doc_date)::date)";

        $q = DB::table('sales_invoices as h')
            ->leftJoin('customers as c', 'h.customer_id', '=', 'c.id')
            ->whereNull('h.deleted_at')
            ->where('h.balance', '>', 0)
            ->whereIn('h.doc_status_id', $this->statusIds(['POSTED']));

        if (! empty($filters['customer_id'])) {
            $q->whereIn('h.customer_id', (array) $filters['customer_id']);
        }

        $q->selectRaw('h.customer_id, h.company, c.name as customer_name, c.area_name')
            ->selectRaw("round(sum(case when {$overdue} <= 0 then h.balance else 0 end)::numeric, 2) as not_due")
            ->selectRaw("round(sum(case when {$overdue} between 1 and 30 then h.balance else 0 end)::numeric, 2) as days_1_30")
            ->selectRaw("round(sum(case when {$overdue} between 31 and 60 then h.balance else 0 end)::numeric, 2) as days_31_60")
            ->selectRaw("round(sum(case when {$overdue} between 61 and 90 then h.balance else 0 end)::numeric, 2) as days_61_90")
            ->selectRaw("round(sum(case when {$overdue} > 90 then h.balance else 0 end)::numeric, 2) as over_90")
            ->selectRaw('round(sum(h.balance)::numeric, 2) as total')
            ->selectRaw('count(*) as invoice_count')
            ->groupBy('h.customer_id', 'h.company', 'c.name', 'c.area_name')
            ->orderByDesc('total');

        $paged = $this->pageRows($q, $definition, $filters, $this->rowCap($filters, $definition['params'] ?? []));

        return ['rows' => $paged['rows'], 'meta' => $paged['meta'] + ['as_of_date' => $asOf]];
    }
}
