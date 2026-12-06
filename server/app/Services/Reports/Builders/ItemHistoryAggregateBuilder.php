<?php

namespace App\Services\Reports\Builders;

use App\Services\Reports\Builders\Concerns\AppliesReportFilters;
use App\Services\Reports\Builders\Concerns\PagesReportRows;
use App\Services\Reports\Builders\Concerns\ResolvesReportOptions;
use App\Services\Reports\ItemHistorySalesReport;

/**
 * Aggregated ITMHIST off-take. Params: movement_codes (list), with_cost (bool),
 * order ('supplier'|'sales'|'qty'|'description'), dimensions (defaults to the
 * per-item listing), default_limit (applied when ranked). Backs CREPT001/002/003,
 * POSRE005/006/007, SREPT025/026/027.
 *
 * Runtime options (group_by / order_by / metric / vat / limit) override the
 * params when the report declares the matching filters — see
 * {@see ResolvesReportOptions}. Item-set filters (supplier, department,
 * classification, category, sub-category, item type, VAT/non-VAT) come through
 * {@see AppliesReportFilters::itemScope()}.
 */
class ItemHistoryAggregateBuilder implements ReportBuilder
{
    use AppliesReportFilters;
    use PagesReportRows;
    use ResolvesReportOptions;

    /** Presentation columns per grouping dimension — rebuilt when group_by changes. */
    private const DIMENSION_COLUMNS = [
        'item' => [
            ['key' => 'item_code', 'label' => 'Item', 'format' => 'mono'],
            ['key' => 'description', 'label' => 'Description', 'width' => '30ch'],
        ],
        'supplier' => [['key' => 'supplier_name', 'label' => 'Supplier', 'width' => '22ch']],
        'department' => [['key' => 'department_name', 'label' => 'Department', 'width' => '20ch']],
        'item_type' => [['key' => 'item_type', 'label' => 'Type', 'width' => '8ch']],
    ];

    /** Sort modes the ITMHIST engine understands. */
    private const ORDERS = ['supplier', 'sales', 'qty', 'description'];

    /** Orders that rank the whole set, making default_limit a deliberate Top-N. */
    private const RANKED_ORDERS = ['sales', 'qty'];

    public function __construct(private readonly ItemHistorySalesReport $engine) {}

    public function build(array $definition, array $filters): array
    {
        $p = $definition['params'];
        $codes = ! empty($filters['movement_codes']) ? (array) $filters['movement_codes'] : $p['movement_codes'];
        $order = $this->optionOrder($filters, $p, self::ORDERS, 'supplier');
        $withCost = $p['with_cost'] ?? false;
        $dimensions = $this->optionDimensions($filters, $p + ['dimensions' => ['item']]);

        // Only a ranked order turns default_limit into a Top-N cap; an
        // alphabetical or by-supplier listing is complete and simply paged.
        $limit = $this->optionLimit($filters, $p, ranked: in_array($order, self::RANKED_ORDERS, true));

        $query = $this->engine->aggregateQuery(
            $filters['period'],
            $codes,
            $dimensions,
            $this->itemScope($filters),
            $withCost,
            // The engine's natural order is by its dimensions; 'supplier' is the
            // legacy report body's supplier→department→code listing, which only
            // means anything on the per-item grouping.
            $order === 'supplier' && $dimensions !== ['item'] ? 'dimension' : $order,
        );

        $paged = $this->pageRows($query, $definition, $filters, $limit);

        $meta = $paged['meta'] + ['movement_codes' => $codes, 'group_by' => $dimensions];

        // Rebuild the dimension columns when regrouped, then apply the
        // metric/vat projection on top — so meta.columns matches the data.
        //
        // The per-item grouping is the definition's own shape, so it keeps the
        // definition's columns verbatim. Rebuilding them from DIMENSION_COLUMNS
        // would silently drop the supplier/department labels the default report
        // body prints, which the query still selects.
        $regrouped = $dimensions === ['item']
            ? null
            : $this->regroupedColumns($definition, $filters, self::DIMENSION_COLUMNS);
        $projected = $this->projectColumns(['columns' => $regrouped ?? ($definition['columns'] ?? [])], $filters);
        if ($projected !== null) {
            $meta['columns'] = $projected;
        } elseif ($regrouped !== null) {
            $meta['columns'] = $regrouped;
        }

        return ['rows' => $this->engine->castOffTakeRows($paged['rows'], $withCost), 'meta' => $meta];
    }
}
