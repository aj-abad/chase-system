<?php

namespace App\Services\Reports\Builders;

use App\Services\Reports\Builders\Concerns\PagesReportRows;
use App\Services\Reports\ReportRunner;

/**
 * A report builder turns a JSON report definition + normalized request filters
 * into rows (plus any builder-specific meta). The {@see ReportRunner}
 * resolves which builder a definition uses via its `builder` key, normalizes the
 * filters from the definition's filter schema, and assembles the final envelope.
 */
interface ReportBuilder
{
    /**
     * `$filters` also carries the reserved paging keys the runner sets on every
     * request — `paginate`, `page`, `per_page`. Query-backed builders hand their
     * query to {@see PagesReportRows::pageRows()},
     * which reads them and returns this method's array verbatim (rows for the
     * page + the paging/truncation/totals meta).
     *
     * @param  array<string, mixed>  $definition  the report definition (registry.json entry)
     * @param  array<string, mixed>  $filters  normalized filters (incl. 'period' => [CarbonImmutable, CarbonImmutable])
     * @return array{rows: iterable<int, object>, meta: array<string, mixed>}
     */
    public function build(array $definition, array $filters): array;
}
