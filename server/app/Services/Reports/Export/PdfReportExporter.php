<?php

namespace App\Services\Reports\Export;

use App\Services\Pdf\PdfFactory;
use App\Services\Reports\ReportSections;
use Symfony\Component\HttpFoundation\Response;

/**
 * Generic landscape-A4 PDF of any report: title + period banner, a bordered
 * table whose columns/widths/alignment derive from meta.columns, a repeating
 * header on page breaks, and a bold TOTAL footer from meta.totals. A sectioned
 * report (meta.sections) prints its group headers and subtotals in sequence.
 * Best for human-readable sizes; large dumps should use XLSX/CSV.
 */
class PdfReportExporter implements ReportExporter
{
    use ExportsReportRows;

    private const PAGE_W = 297.0;   // A4 landscape width (mm)

    private const PAGE_H = 210.0;   // A4 landscape height (mm)

    private const MARGIN = 12.0;

    private const FONT = 'GeistMono';

    private const MM_PER_CHAR = 1.5; // GeistMono advance at ~7pt

    public function export(iterable $rows, array $meta): Response
    {
        return new Response($this->render($rows, $meta), 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => 'attachment; filename="'.$this->filename($meta, 'pdf').'"',
        ]);
    }

    private function render(iterable $rows, array $meta): string
    {
        // A sectioned dimension is named by its group header, not a column.
        $columns = array_values(array_filter($this->columns($meta), fn ($c) => empty($c['section'])));
        $meta['columns'] = $columns;
        $pdf = PdfFactory::makeA4Landscape();
        $usable = self::PAGE_W - 2 * self::MARGIN;
        $widths = $this->columnWidths($columns, $usable);
        $bottom = self::PAGE_H - 10;

        // Title + sub-banner.
        $pdf->SetFont(self::FONT, 'B', 13);
        $pdf->Cell(0, 7, self::ascii((string) ($meta['title'] ?? 'Report')), 0, 1, 'L');
        $pdf->SetFont(self::FONT, '', 8);
        $sub = [];
        if (! empty($meta['report'])) {
            $sub[] = (string) $meta['report'];
        }
        if (! empty($meta['start_date'])) {
            $sub[] = $meta['start_date'].' to '.($meta['end_date'] ?? '');
        }
        $sub[] = ((int) ($meta['count'] ?? 0)).' rows';
        $pdf->Cell(0, 5, self::ascii(implode('   -   ', $sub)), 0, 1, 'L');
        $pdf->Ln(1);

        $head = function () use ($pdf, $columns, $widths) {
            $pdf->SetFont(self::FONT, 'B', 7.5);
            $pdf->SetFillColor(235, 235, 235);
            foreach ($columns as $i => $col) {
                $pdf->Cell($widths[$i], 6, self::clip((string) ($col['label'] ?? $col['key']), $widths[$i]), 1, 0, $this->align($col), true);
            }
            $pdf->Ln();
        };
        $head();

        $pdf->SetFont(self::FONT, '', 7);
        $i = 0;
        $byKey = [];
        foreach ($columns as $col) {
            $byKey[$col['key']] = $col;
        }
        $formatLabel = fn ($row, string $key) => $this->displayValue($row, $byKey[$key] ?? ['key' => $key], 0);
        $sections = $meta['sections'] ?? [];
        $items = $sections !== []
            ? ReportSections::interleave($rows, $sections, $formatLabel)
            : (function () use ($rows) {
                foreach ($rows as $row) {
                    yield ['kind' => 'row', 'level' => 0, 'row' => $row];
                }
            })();

        foreach ($items as $item) {
            if ($pdf->GetY() > $bottom) {
                $pdf->AddPage();
                $head();
                $pdf->SetFont(self::FONT, '', 7);
            }
            if ($item['kind'] === 'header') {
                // A group header spans the table; deeper levels indent.
                $pdf->SetFont(self::FONT, 'B', 7.5);
                $pdf->SetFillColor(245, 245, 245);
                $pdf->Cell(array_sum($widths), 6, self::clip(str_repeat('   ', $item['level']).$item['label'], array_sum($widths)), 1, 1, 'L', true);
                $pdf->SetFont(self::FONT, '', 7);

                continue;
            }
            if ($item['kind'] === 'subtotal') {
                $pdf->SetFont(self::FONT, 'B', 7);
                $this->summaryRow($pdf, $columns, $widths, $meta, $item['totals'], $item['label'], 5.5);
                $pdf->SetFont(self::FONT, '', 7);

                continue;
            }
            $row = $item['row'];
            foreach ($columns as $ci => $col) {
                $pdf->Cell($widths[$ci], 5, self::clip($this->displayValue($row, $col, $i), $widths[$ci]), 1, 0, $this->align($col));
            }
            $pdf->Ln();
            $i++;
        }

        if (($meta['totals'] ?? []) !== []) {
            if ($pdf->GetY() > $bottom) {
                $pdf->AddPage();
                $head();
            }
            $pdf->SetFont(self::FONT, 'B', 7);
            $this->summaryRow($pdf, $columns, $widths, $meta, $meta['totals'], 'TOTAL', 6);
        }

        return $pdf->Output('S');
    }

    /**
     * A TOTAL / subtotal row: the label spans every column before the first
     * figure, so a long group name is not clipped to a narrow leading column.
     */
    private function summaryRow($pdf, array $columns, array $widths, array $meta, array $values, string $label, float $height): void
    {
        $totalled = array_keys($meta['totals'] ?? []);
        $first = null;
        foreach ($columns as $ci => $col) {
            if (in_array($col['key'], $totalled, true) && array_key_exists($col['key'], $values)) {
                $first = $ci;
                break;
            }
        }
        $span = $first === null ? count($columns) : $first;
        $labelWidth = array_sum(array_slice($widths, 0, max(1, $span)));
        $pdf->Cell($labelWidth, $height, self::clip($label, $labelWidth), 1, 0, 'L');
        foreach (array_slice($columns, max(1, $span), null, true) as $ci => $col) {
            $text = in_array($col['key'], $totalled, true) && array_key_exists($col['key'], $values)
                ? number_format((float) $values[$col['key']], 2)
                : '';
            $pdf->Cell($widths[$ci], $height, self::clip($text, $widths[$ci]), 1, 0, $this->align($col));
        }
        $pdf->Ln();
    }

    private function align(array $col): string
    {
        $format = $col['format'] ?? null;

        return ($this->isNumericFormat($format) || $format === 'index') ? 'R' : 'L';
    }

    /**
     * Distribute the usable width across columns by a format-based weight
     * (description/text widest, numbers/dates narrower).
     *
     * @return list<float>
     */
    private function columnWidths(array $columns, float $usable): array
    {
        $weights = array_map(fn ($col) => match ($col['format'] ?? 'text') {
            'index' => 0.4,
            'currency', 'number', 'percent' => 1.3,
            'date' => 1.1,
            'mono' => 1.4,
            default => 2.2,
        }, $columns);
        $sum = array_sum($weights) ?: 1.0;

        return array_map(fn ($w) => round($usable * $w / $sum, 2), $weights);
    }

    private static function clip(string $text, float $widthMm): string
    {
        $text = self::ascii($text);
        $max = max(1, (int) floor($widthMm / self::MM_PER_CHAR));

        return strlen($text) > $max ? substr($text, 0, $max) : $text;
    }

    private static function ascii(string $text): string
    {
        return PdfFactory::text($text);
    }
}
