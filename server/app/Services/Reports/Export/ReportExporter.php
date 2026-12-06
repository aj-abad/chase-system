<?php

namespace App\Services\Reports\Export;

use Symfony\Component\HttpFoundation\Response;

/**
 * Renders a report's {data, meta} envelope into a downloadable file. One
 * implementation per output format (PDF / XLSX / CSV); all are generic over the
 * envelope, so they work for every report in the registry.
 */
interface ReportExporter
{
    /**
     * @param  iterable<int, object|array>  $rows
     * @param  array<string, mixed>  $meta
     */
    public function export(iterable $rows, array $meta): Response;
}
