<?php

namespace App\Services\Reports\Export;

use OpenSpout\Common\Entity\Row;
use OpenSpout\Writer\XLSX\Writer;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpFoundation\ResponseHeaderBag;

/**
 * Writes the report to XLSX via openspout (streaming, low memory — required for
 * large reports; PhpSpreadsheet buffers the whole sheet). openspout's zip
 * backend needs a seekable target, so it writes to a temp file that the
 * response streams and then deletes.
 */
class XlsxReportExporter implements ReportExporter
{
    use ExportsReportRows;

    public function export(iterable $rows, array $meta): Response
    {
        $columns = $this->columns($meta);
        $tmp = tempnam(sys_get_temp_dir(), 'rpt_xlsx_');

        $writer = new Writer;
        $writer->openToFile($tmp);
        $writer->addRow(Row::fromValues(array_map(fn ($c) => $c['label'] ?? $c['key'], $columns)));

        $i = 0;
        foreach ($rows as $row) {
            $writer->addRow(Row::fromValues(array_map(fn ($c) => $this->scalarValue($row, $c, $i), $columns)));
            $i++;
        }

        if (($totals = $this->totalsCells($meta, false)) !== null) {
            $writer->addRow(Row::fromValues($totals));
        }

        $writer->close();

        $response = new BinaryFileResponse($tmp);
        $response->headers->set('Content-Type', 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
        $response->setContentDisposition(ResponseHeaderBag::DISPOSITION_ATTACHMENT, $this->filename($meta, 'xlsx'));
        $response->deleteFileAfterSend(true);

        return $response;
    }
}
