<?php

namespace App\Services\Reports\Builders;

use App\Services\Reports\Builders\Concerns\AppliesReportFilters;
use App\Services\Reports\Builders\Concerns\PagesReportRows;
use App\Services\Reports\ItemHistorySalesReport;

/**
 * Raw ITMHIST off-take movement lines. Params: movement_codes (list), default_limit.
 * Backs CREPT004/005 and POSRE011.
 */
class ItemHistoryLinesBuilder implements ReportBuilder
{
    use AppliesReportFilters;
    use PagesReportRows;

    public function __construct(private readonly ItemHistorySalesReport $engine) {}

    public function build(array $definition, array $filters): array
    {
        $p = $definition['params'];
        $codes = ! empty($filters['movement_codes']) ? (array) $filters['movement_codes'] : $p['movement_codes'];

        $query = $this->engine->movementLinesQuery($filters['period'], $codes, $this->itemScope($filters));

        $paged = $this->pageRows($query, $definition, $filters, $this->rowCap($filters, $p, 5000));

        return ['rows' => $paged['rows'], 'meta' => $paged['meta'] + ['movement_codes' => $codes]];
    }
}
