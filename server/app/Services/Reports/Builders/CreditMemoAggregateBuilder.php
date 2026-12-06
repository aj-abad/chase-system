<?php

namespace App\Services\Reports\Builders;

use App\Services\Reports\Builders\Concerns\AppliesReportFilters;
use App\Services\Reports\Builders\Concerns\PagesReportRows;
use App\Services\Reports\Builders\Concerns\ResolvesReportOptions;
use App\Services\Reports\CreditMemoItemReport;

/**
 * Aggregated TCM2 credit-memo (customer-return) lines grouped by one or more
 * dimensions — the returns analog of {@see SalesInvoiceAggregateBuilder}. Params:
 * dimensions (list of supplier|customer|salesman|item|area), order
 * ('dimension'|'returns'|'qty'), default_limit. Runtime options (group_by /
 * order_by / metric / vat / limit) override the params — see ResolvesReportOptions.
 */
class CreditMemoAggregateBuilder implements ReportBuilder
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
        'area' => [['key' => 'area_name', 'label' => 'Area', 'width' => '20ch']],
    ];

    public function __construct(private readonly CreditMemoItemReport $engine) {}

    public function build(array $definition, array $filters): array
    {
        $p = $definition['params'];
        $dimensions = $this->optionDimensions($filters, $p);
        $order = $this->optionOrder($filters, $p, ['dimension', 'returns', 'qty'], 'dimension');
        $limit = $this->optionLimit($filters, $p, ranked: $order !== 'dimension');

        $paged = $this->pageRows(
            $this->engine->aggregateQuery($filters['period'], $dimensions, $this->salesFilters($filters), $order),
            $definition,
            $filters,
            $limit,
        );

        $rows = $this->engine->castAggregateRows($paged['rows']);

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
