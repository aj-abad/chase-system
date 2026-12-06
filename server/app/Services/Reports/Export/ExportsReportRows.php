<?php

namespace App\Services\Reports\Export;

/**
 * Shared helpers for the report exporters: column extraction, value coercion
 * (raw numeric for spreadsheets vs formatted for print), and the trailing
 * TOTAL row derived from meta.totals. Operates on the {data, meta} envelope
 * produced by ReportRunner, so every current and future report exports without
 * per-report code.
 */
trait ExportsReportRows
{
    /** @return list<array<string, mixed>> */
    protected function columns(array $meta): array
    {
        return array_values($meta['columns'] ?? []);
    }

    protected function rawValue(object|array $row, string $key): mixed
    {
        return is_array($row) ? ($row[$key] ?? null) : ($row->{$key} ?? null);
    }

    protected function isNumericFormat(?string $format): bool
    {
        return in_array($format, ['currency', 'number', 'percent'], true);
    }

    /** Raw scalar for CSV/XLSX — numbers stay numeric so spreadsheets can sum. */
    protected function scalarValue(object|array $row, array $col, int $index): float|int|string
    {
        $format = $col['format'] ?? null;
        if ($format === 'index') {
            return $index + 1;
        }
        $v = $this->rawValue($row, $col['key']);
        if ($v === null || $v === '') {
            return '';
        }

        return $this->isNumericFormat($format) ? (float) $v : (string) $v;
    }

    /** Formatted string for PDF — matches the on-screen presentation. */
    protected function displayValue(object|array $row, array $col, int $index): string
    {
        $format = $col['format'] ?? null;
        if ($format === 'index') {
            return (string) ($index + 1);
        }
        $v = $this->rawValue($row, $col['key']);
        if ($v === null || $v === '') {
            return '';
        }

        return match ($format) {
            'currency', 'number' => number_format((float) $v, 2),
            'percent' => number_format((float) $v, 2).'%',
            default => (string) $v,
        };
    }

    /**
     * The TOTAL row aligned to column order: the label sits in the first
     * non-numeric column, each totalled column shows its sum, others blank.
     * Returns null when the report declares no totals.
     *
     * @return list<float|string>|null
     */
    protected function totalsCells(array $meta, bool $formatted): ?array
    {
        $totals = $meta['totals'] ?? [];
        if ($totals === []) {
            return null;
        }

        return $this->summaryCells($meta, $totals, 'TOTAL', $formatted);
    }

    /**
     * A summary row (the grand TOTAL, or a section subtotal) aligned to column
     * order: only the report's totalled columns show a figure, the label sits
     * in the first non-numeric column.
     *
     * @param  array<string, float|int|string>  $values  key => figure (a subtotal map may carry more keys than are totalled)
     * @return list<float|string>
     */
    protected function summaryCells(array $meta, array $values, string $label, bool $formatted): array
    {
        $totalled = array_keys($meta['totals'] ?? []);
        $labelPlaced = false;
        $cells = [];
        foreach ($this->columns($meta) as $col) {
            $key = $col['key'];
            $format = $col['format'] ?? null;
            if (in_array($key, $totalled, true) && array_key_exists($key, $values)) {
                $cells[] = $formatted ? number_format((float) $values[$key], 2) : (float) $values[$key];
            } elseif (! $labelPlaced && ! $this->isNumericFormat($format) && $format !== 'index') {
                $cells[] = $label;
                $labelPlaced = true;
            } else {
                $cells[] = '';
            }
        }
        if (! $labelPlaced && $cells !== []) {
            $cells[0] = $label;
        }

        return $cells;
    }

    protected function filename(array $meta, string $ext): string
    {
        return ($meta['slug'] ?? 'report').'-'.now()->format('Ymd').'.'.$ext;
    }
}
