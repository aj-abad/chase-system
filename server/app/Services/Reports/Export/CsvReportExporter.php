<?php

namespace App\Services\Reports\Export;

use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpFoundation\StreamedResponse;

/** Streams the report as CSV (numbers raw so spreadsheets can re-sum). */
class CsvReportExporter implements ReportExporter
{
    use ExportsReportRows;

    public function export(iterable $rows, array $meta): Response
    {
        $columns = $this->columns($meta);

        $response = new StreamedResponse(function () use ($rows, $columns, $meta) {
            $out = fopen('php://output', 'w');
            // Explicit escape ('') — RFC-4180 quoting, and silences the PHP 8.4
            // fputcsv default-escape deprecation.
            fputcsv($out, array_map(fn ($c) => $c['label'] ?? $c['key'], $columns), ',', '"', '');

            $i = 0;
            foreach ($rows as $row) {
                fputcsv($out, array_map(fn ($c) => $this->scalarValue($row, $c, $i), $columns), ',', '"', '');
                $i++;
            }

            if (($totals = $this->totalsCells($meta, false)) !== null) {
                fputcsv($out, $totals, ',', '"', '');
            }

            fclose($out);
        });

        $response->headers->set('Content-Type', 'text/csv; charset=UTF-8');
        $response->headers->set('Content-Disposition', 'attachment; filename="'.$this->filename($meta, 'csv').'"');

        return $response;
    }
}
