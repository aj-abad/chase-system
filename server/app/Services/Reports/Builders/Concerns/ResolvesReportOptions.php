<?php

namespace App\Services\Reports\Builders\Concerns;

/**
 * Runtime report options (P4.2) for the aggregate builders. A report opts in by
 * declaring `select` filters (group_by / order_by / metric / vat / limit) in its
 * registry entry; these helpers read them, falling back to the definition's fixed
 * `params` so reports without the filters keep their current behaviour.
 *
 *  - group_by → the grouping dimensions (comma list, e.g. "supplier,item")
 *  - order_by → the sort mode (validated against the engine's allowed set)
 *  - limit    → Top-N cap (already clamped by ReportRunner)
 *  - metric   → amount | qty | both  → column projection
 *  - vat      → vat | nonvat         → column projection
 *
 * metric/vat re-shape the visible column set, not the query — every metric is
 * always computed; projecting `meta.columns` keeps the on-screen table and the
 * export in lock-step (the FE renders meta.columns when present).
 */
trait ResolvesReportOptions
{
    /** @return list<string> */
    protected function optionDimensions(array $filters, array $params): array
    {
        $raw = $filters['group_by'] ?? null;
        if (is_string($raw) && $raw !== '') {
            $dims = array_values(array_filter(array_map('trim', explode(',', $raw))));
            if ($dims !== []) {
                return $dims;
            }
        }

        return $params['dimensions'];
    }

    /**
     * @param  list<string>  $allowed
     */
    protected function optionOrder(array $filters, array $params, array $allowed, string $default): string
    {
        $order = $filters['order_by'] ?? ($params['order'] ?? $default);

        return in_array($order, $allowed, true) ? $order : $default;
    }

    protected function optionLimit(array $filters, array $params, bool $ranked): ?int
    {
        if (isset($filters['limit']) && $filters['limit'] !== '') {
            return max(1, (int) $filters['limit']);
        }

        return $ranked ? ($params['default_limit'] ?? null) : null;
    }

    /** Metric/value column keys the aggregate engines emit. */
    private const METRIC_KEYS = ['qty', 'gross', 'sales', 'returns', 'discount', 'vat', 'cost', 'gross_profit', 'margin_pct', 'invoice_count', 'memo_count', 'line_count'];

    /**
     * Rebuild `meta.columns` for a runtime regrouping: the selected dimensions'
     * presentation columns (from $dimensionMap) replace the definition's default
     * dimension columns, keeping any leading index column and the metric columns.
     * Returns null when no group_by is active. The caller still applies
     * {@see projectColumns} (metric/vat) on top of the result.
     *
     * @param  array<string, list<array<string, mixed>>>  $dimensionMap
     * @return list<array<string, mixed>>|null
     */
    protected function regroupedColumns(array $definition, array $filters, array $dimensionMap): ?array
    {
        $raw = $filters['group_by'] ?? null;
        if (! is_string($raw) || $raw === '') {
            return null;
        }
        $dims = array_values(array_filter(array_map('trim', explode(',', $raw))));
        if ($dims === []) {
            return null;
        }

        $defCols = $definition['columns'] ?? [];
        $index = array_values(array_filter($defCols, static fn ($c) => ($c['format'] ?? '') === 'index'));
        $metrics = array_values(array_filter($defCols, static fn ($c) => in_array($c['key'] ?? '', self::METRIC_KEYS, true)));

        $dimCols = [];
        foreach ($dims as $dim) {
            foreach ($dimensionMap[$dim] ?? [] as $col) {
                $dimCols[] = $col;
            }
        }

        return array_merge($index, $dimCols, $metrics);
    }

    /**
     * Project the definition columns down to the metric/vat selection. Returns
     * null when neither option is set (so `meta.columns` stays the full set).
     *
     * @return list<array<string, mixed>>|null
     */
    protected function projectColumns(array $definition, array $filters): ?array
    {
        $metric = $filters['metric'] ?? null;   // amount | qty | both
        $vat = $filters['vat'] ?? null;          // vat | nonvat

        if (($metric === null || $metric === 'both') && $vat === null) {
            return null;
        }

        $money = ['currency', 'percent'];

        return array_values(array_filter($definition['columns'] ?? [], static function ($col) use ($metric, $vat, $money) {
            $key = $col['key'] ?? '';
            $format = $col['format'] ?? '';

            if ($metric === 'qty' && in_array($format, $money, true)) {
                return false;   // quantity-only: drop money / margin columns
            }
            if ($metric === 'amount' && $key === 'qty') {
                return false;   // amount-only: drop the quantity column
            }
            if ($vat === 'nonvat' && $key === 'vat') {
                return false;   // non-VAT: drop the VAT column
            }

            return true;
        }));
    }
}
