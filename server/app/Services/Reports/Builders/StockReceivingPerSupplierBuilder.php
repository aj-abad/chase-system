<?php

namespace App\Services\Reports\Builders;

use App\Services\Reports\Builders\Concerns\AppliesReportFilters;
use App\Services\Reports\Builders\Concerns\PagesReportRows;
use Illuminate\Support\Facades\DB;

/**
 * TREPT015 — Stock Receiving per Supplier (aggregated): receiving totals grouped by
 * supplier over the period, optional status / doc-type / supplier filters.
 */
class StockReceivingPerSupplierBuilder implements ReportBuilder
{
    use AppliesReportFilters;
    use PagesReportRows;

    public function build(array $definition, array $filters): array
    {
        $q = DB::table('stock_receivings as h')
            ->leftJoin('suppliers as s', 'h.supplier_id', '=', 's.id')
            ->whereNull('h.deleted_at');

        if (isset($filters['period'])) {
            $q->whereBetween('h.rr_date', $this->periodStrings($filters));
        }
        if (! empty($filters['status']) && ! in_array('ALL', (array) $filters['status'], true)) {
            $q->whereIn('h.doc_status_id', $this->statusIds((array) $filters['status']));
        }
        if (! empty($filters['supplier_id'])) {
            $q->whereIn('h.supplier_id', (array) $filters['supplier_id']);
        }
        if (! empty($filters['doc_type'])) {
            $q->whereIn('h.doc_type', (array) $filters['doc_type']);
        }

        $q->selectRaw('h.supplier_id, s.name as supplier_name, count(*) as document_count')
            ->selectRaw('round(sum(h.rr_amount)::numeric, 2) as total_amount')
            ->selectRaw('round(sum(h.rr_qty)::numeric, 2) as total_qty')
            ->groupBy('h.supplier_id', 's.name')
            ->orderBy('s.name');

        return $this->pageRows($q, $definition, $filters, $this->rowCap($filters, $definition['params'] ?? []));
    }
}
