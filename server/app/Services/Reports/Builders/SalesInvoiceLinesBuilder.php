<?php

namespace App\Services\Reports\Builders;

use App\Services\Reports\Builders\Concerns\AppliesReportFilters;
use App\Services\Reports\Builders\Concerns\PagesReportRows;
use App\Services\Reports\SalesInvoiceItemReport;

/**
 * Raw TSI2 sales-invoice lines with the discount breakdown. Params: default_limit.
 * Backs SREPT036/038 (raw data).
 *
 * The widest report in the catalogue — a multi-year period matches millions of
 * lines — so it is paged rather than cut to `default_limit`; see PagesReportRows.
 */
class SalesInvoiceLinesBuilder implements ReportBuilder
{
    use AppliesReportFilters;
    use PagesReportRows;

    public function __construct(private readonly SalesInvoiceItemReport $engine) {}

    public function build(array $definition, array $filters): array
    {
        $query = $this->engine->linesQuery($filters['period'], $this->salesFilters($filters));

        return $this->pageRows($query, $definition, $filters, $this->rowCap($filters, $definition['params'] ?? [], 10000));
    }
}
