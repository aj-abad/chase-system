<?php

namespace App\Services\Reports\Builders;

use App\Services\Reports\Builders\Concerns\AppliesReportFilters;
use App\Services\Reports\Builders\Concerns\PagesReportRows;
use Illuminate\Support\Facades\DB;

/**
 * TREPT007 — Payment from Customer register with applied-invoice lines nested under
 * each payment header. ar_payments has no doc-status FK (status implicit via posted_at).
 */
class PaymentFromCustomerBuilder implements ReportBuilder
{
    use AppliesReportFilters;
    use PagesReportRows;

    public function build(array $definition, array $filters): array
    {
        $q = DB::table('ar_payments as h')->whereNull('h.deleted_at');
        if (isset($filters['period'])) {
            $q->whereBetween('h.doc_date', $this->periodStrings($filters));
        }

        if (! empty($filters['customer_code'])) {
            $codes = (array) $filters['customer_code'];
            $q->whereExists(fn ($sub) => $sub->select(DB::raw(1))->from('ar_payment_items as it')
                ->whereColumn('it.ar_payment_id', 'h.id')->whereIn('it.customer_code', $codes));
        }

        $q->select(
            'h.id', 'h.id as doc_no', 'h.doc_date', 'h.collector_code',
            'h.amount_paid', 'h.amount_ar', 'h.pay_cash', 'h.pay_check', 'h.pay_cm', 'h.pay_cn',
        )->selectRaw("case when h.posted_at is not null then 'POSTED' else 'OPEN' end as doc_status")
            ->orderBy('h.doc_date')->orderBy('h.id');

        // Applied-invoice lines are nested per payment, so they are fetched for
        // the page's headers only — one extra query per page, not per report.
        $paged = $this->pageRows($q, $definition, $filters, $this->rowCap($filters, $definition['params'] ?? [], 5000));
        $rows = $paged['rows'];

        $items = DB::table('ar_payment_items')
            ->whereIn('ar_payment_id', $rows->pluck('id'))
            ->select('ar_payment_id', 'si_number', 'customer_code', 'company', 'gross_amount', 'balance', 'cash_amount', 'check_amount', 'cm_amount', 'cn_amount')
            ->get()->groupBy('ar_payment_id');

        $rows->each(fn ($p) => $p->items = $items->get($p->id, collect())->values());

        return $paged;
    }
}
