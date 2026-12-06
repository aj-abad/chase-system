<?php

namespace App\Services\Reports\Builders;

use App\Services\Reports\Builders\Concerns\AppliesReportFilters;
use App\Services\Reports\Builders\Concerns\PagesReportRows;
use App\Services\Reports\Builders\Concerns\ResolvesReportOptions;
use App\Services\Reports\SalesInvoiceItemReport;

/**
 * Aggregated TSI2 sales-invoice lines grouped by one or more dimensions. Params:
 * dimensions (list of supplier|customer|salesman|item|invoice|area), order
 * ('dimension'|'sales'|'gross_profit'|'qty'), default_limit (applied when ranked).
 * Backs the bulk of SREPTS (013-021, 028-035, 039-041). Runtime options
 * (group_by / order_by / metric / vat / limit) override the params when the
 * report declares the matching filters — see ResolvesReportOptions.
 */
class SalesInvoiceAggregateBuilder implements ReportBuilder
{
    use AppliesReportFilters;
    use PagesReportRows;
    use ResolvesReportOptions;

    /** Presentation columns per grouping dimension — rebuilt when group_by changes. */
    private const DIMENSION_COLUMNS = [
        'supplier' => [['key' => 'supplier_name', 'label' => 'Supplier', 'width' => '22ch']],
        'customer' => [['key' => 'customer_name', 'label' => 'Customer', 'width' => '24ch']],
        'salesman' => [['key' => 'salesman_name', 'label' => 'Salesman', 'width' => '20ch']],
        'item' => [['key' => 'item_code', 'label' => 'Item', 'format' => 'mono'], ['key' => 'description', 'label' => 'Description', 'width' => '30ch']],
        'invoice' => [['key' => 'doc_no', 'label' => 'Doc No.'], ['key' => 'doc_date', 'label' => 'Date', 'format' => 'date'], ['key' => 'si_number', 'label' => 'SI #']],
        'area' => [['key' => 'area_name', 'label' => 'Area', 'width' => '20ch']],
    ];

    public function __construct(private readonly SalesInvoiceItemReport $engine) {}

    public function build(array $definition, array $filters): array
    {
        $p = $definition['params'];
        $dimensions = $this->optionDimensions($filters, $p);
        $order = $this->optionOrder($filters, $p, ['dimension', 'sales', 'gross_profit', 'qty'], 'dimension');
        // A ranked order makes default_limit a deliberate Top-N, so it caps the
        // whole result set; the unranked (by-dimension) listing is uncapped and
        // simply paged.
        $limit = $this->optionLimit($filters, $p, ranked: $order !== 'dimension');

        $paged = $this->pageRows(
            $this->engine->aggregateQuery($filters['period'], $dimensions, $this->salesFilters($filters), $order),
            $definition,
            $filters,
            $limit,
        );

        $rows = $this->engine->castAggregateRows($paged['rows']);

        // Rebuild the dimension columns when regrouped, then apply the
        // metric/vat projection on top — so meta.columns matches the data.
        $meta = $paged['meta'] + ['group_by' => $dimensions];
        $regrouped = $this->regroupedColumns($definition, $filters, self::DIMENSION_COLUMNS);
        $projected = $this->projectColumns(['columns' => $regrouped ?? ($definition['columns'] ?? [])], $filters);
        if ($projected !== null) {
            $meta['columns'] = $projected;
        } elseif ($regrouped !== null) {
            $meta['columns'] = $regrouped;
        }

        return ['rows' => $rows, 'meta' => $meta];
    }
}
