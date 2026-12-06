<?php

namespace App\Services\Reports\Builders;

use App\Services\Reports\Builders\Concerns\PagesReportRows;
use App\Services\Reports\Builders\Concerns\ResolvesReportOptions;
use App\Services\Reports\ReportSections;
use App\Services\Reports\VendorNetSalesReport;

/**
 * Vendor net-sales reports (sales minus B.O./GS returns) over
 * {@see VendorNetSalesReport}. Params:
 *
 *  - dimensions  list of supplier|area|channel|coverage|salesman|customer|item|invoice|memo
 *  - side        both (default) | sales | returns
 *  - mode        aggregate (default: one row per dimension combination) |
 *                lines (one row per invoice/memo line, returns negated)
 *  - sections    group headers + subtotals on leading dimensions — a list of
 *                dimension names or {dimension, subtotal?, label?} objects;
 *                in aggregate mode they must be a prefix of `dimensions`
 *  - order       dimension (default) | sales | net | qty
 *
 * Runtime options (group_by / order_by / max_qty / max_amount) apply when the
 * definition declares the matching filters. Section subtotals are computed
 * server-side over the whole group — never over the page — and only for the
 * groups on the page; `meta.sections` carries them keyed by the group's
 * dimension keys so the table and the PDF can interleave them.
 */
class VendorNetSalesBuilder implements ReportBuilder
{
    use PagesReportRows;
    use ResolvesReportOptions;

    public function __construct(private readonly VendorNetSalesReport $engine) {}

    public function build(array $definition, array $filters): array
    {
        $p = $definition['params'];
        $dimensions = $this->optionDimensions($filters, $p);
        $side = $p['side'] ?? 'both';
        $mode = $p['mode'] ?? 'aggregate';
        $order = $this->optionOrder($filters, $p, ['dimension', 'sales', 'net', 'qty'], 'dimension');
        $sections = ReportSections::normalize($p['sections'] ?? [], $dimensions, $mode);
        $engineFilters = $this->engineFilters($filters);

        $query = $mode === 'lines'
            ? $this->engine->linesQuery($filters['period'], $engineFilters, array_column($sections, 'dimension'), $side)
            : $this->engine->aggregateQuery($filters['period'], $dimensions, $engineFilters, $order, $side);

        $paged = $this->pageRows($query, $definition, $filters, $this->rowCap($filters, $p));
        $rows = $this->engine->castRows($paged['rows']);
        $meta = $paged['meta'] + ['group_by' => $dimensions];

        // Regrouped at runtime: the dimension columns follow the new grouping,
        // the metric columns stay as the definition lists them.
        if (($filters['group_by'] ?? '') !== '' && $mode !== 'lines') {
            $meta['columns'] = $this->regrouped($definition, $dimensions);
        }

        if ($sections !== []) {
            $meta['sections'] = $this->sections($sections, $rows, $paged['meta'], $query, $filters, $engineFilters, $side, $mode);
            // The sectioned dimensions are named by their group header, so their
            // columns are tagged for the table and the PDF to hide; the flat
            // CSV/XLSX exports keep them, where every row must stand alone.
            $sectioned = [];
            foreach ($sections as $section) {
                foreach (VendorNetSalesReport::DIMENSIONS[$section['dimension']]['columns'] as $col) {
                    $sectioned[$col['key']] = true;
                }
            }
            $meta['columns'] = array_map(
                fn ($col) => isset($sectioned[$col['key']]) ? $col + ['section' => true] : $col,
                $meta['columns'] ?? $definition['columns'] ?? [],
            );
        }

        return ['rows' => $rows, 'meta' => $meta];
    }

    /** Engine filter keys the request may carry, passed through as-is. */
    private function engineFilters(array $filters): array
    {
        $keys = ['supplier_id', 'salesman_id', 'customer_id', 'area', 'customer_type_id', 'customer_group_id', 'item_id', 'department_id', 'category_id', 'doc_type', 'status', 'max_qty', 'max_amount'];

        return array_intersect_key($filters, array_flip($keys));
    }

    /**
     * Per section level: the key/label aliases, the subtotals for the groups on
     * this page, and whether the page's last group closes on this page (so the
     * client knows whether to print its subtotal now or on the next page).
     *
     * @param  list<array{dimension: string, subtotal: bool, label: list<string>}>  $sections
     * @return list<array<string, mixed>>
     */
    private function sections(array $sections, $rows, array $pageMeta, $query, array $filters, array $engineFilters, string $side, string $mode): array
    {
        $levels = [];
        $keyAliases = [];
        $restrict = [];
        $next = null;
        if ($rows->isNotEmpty() && ($pageMeta['to'] ?? 0) < ($pageMeta['total'] ?? 0)) {
            $next = (clone $query)->offset((int) $pageMeta['to'])->limit(1)->first();
        }
        $last = $rows->last();

        foreach ($sections as $i => $section) {
            $spec = VendorNetSalesReport::DIMENSIONS[$section['dimension']];
            $keyAliases[] = $spec['key'];
            $level = [
                'dimension' => $section['dimension'],
                'key' => $spec['key'],
                'label' => $spec['label'],
                'label_keys' => $section['label'],
                'subtotal' => $section['subtotal'],
                'ends_on_page' => $next === null
                    || ReportSections::compositeKey($next, $keyAliases) !== ReportSections::compositeKey($last, $keyAliases),
            ];

            // Narrow the subtotal query to the groups on this page, at every level.
            $restrict[$section['dimension']] = $rows->pluck($spec['key'])->unique()->values()->all();

            if ($section['subtotal'] && $rows->isNotEmpty()) {
                $dims = array_column(array_slice($sections, 0, $i + 1), 'dimension');
                $groups = $this->engine->castRows(
                    $this->engine->aggregateQuery($filters['period'], $dims, $engineFilters + ['restrict' => $restrict], 'dimension', $side)->get()
                );
                $subtotals = [];
                foreach ($groups as $group) {
                    $totals = array_intersect_key((array) $group, VendorNetSalesReport::METRICS);
                    if ($mode === 'lines') {
                        // Line listings total their `amount` / `qty` columns:
                        // the group's net figures, signed like the lines.
                        $totals['amount'] = $side === 'returns' ? $totals['ret_total'] : $totals['net'];
                        $totals['qty'] = $side === 'returns' ? $totals['ret_qty_bo'] + $totals['ret_qty_gs'] : $totals['net_qty'];
                    }
                    $subtotals[ReportSections::compositeKey($group, $keyAliases)] = $totals;
                }
                $level['subtotals'] = $subtotals;
            }

            $levels[] = $level;
        }

        return $levels;
    }

    /** @return list<array<string, mixed>> */
    private function regrouped(array $definition, array $dimensions): array
    {
        $dimensionKeys = [];
        foreach (VendorNetSalesReport::DIMENSIONS as $spec) {
            foreach ($spec['columns'] as $col) {
                $dimensionKeys[$col['key']] = true;
            }
        }
        $metrics = array_values(array_filter($definition['columns'] ?? [], fn ($c) => ! isset($dimensionKeys[$c['key']])));
        $dimCols = [];
        foreach ($dimensions as $dim) {
            foreach (VendorNetSalesReport::DIMENSIONS[$dim]['columns'] as $col) {
                $dimCols[] = $col;
            }
        }

        return array_merge($dimCols, $metrics);
    }
}
