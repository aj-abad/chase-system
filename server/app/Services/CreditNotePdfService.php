<?php

namespace App\Services;

use App\Models\CreditNote;
use App\Services\Pdf\PdfFactory;

/**
 * Credit-note document PDF (A4 portrait) via the shared FPDF factory.
 * Header block + line table + total, mirroring the legacy d_print_credit_note
 * layout closely enough to be operationally faithful (pixel-exact tuning against
 * the physical template is a presentation follow-up).
 */
class CreditNotePdfService
{
    public static function generate(CreditNote $creditNote): string
    {
        $creditNote->loadMissing(['items', 'cnCustomer', 'site']);

        $pdf = PdfFactory::makeA4Portrait();
        $font = 'GeistMono';

        // Title
        $pdf->SetFont($font, 'B', 16);
        $pdf->Cell(0, 8, 'CREDIT NOTE', 0, 1, 'C');
        $pdf->SetFont($font, '', 9);
        $pdf->Cell(0, 5, 'Chase Distribution Incorporated', 0, 1, 'C');
        $pdf->Ln(4);

        // Header fields
        $customer = $creditNote->cnCustomer->name ?? $creditNote->customer_code ?? '';
        $pdf->SetFont($font, '', 10);
        self::field($pdf, 'No.', $creditNote->legacy_doc_no ?? '—', 'Date', (string) ($creditNote->credit_date ?? ''));
        self::field($pdf, 'Customer', $customer, 'Site', (string) ($creditNote->site_code ?? ''));
        self::field($pdf, 'Prepared by', (string) ($creditNote->prepared_by ?? ''), 'Status', (string) $creditNote->doc_status_name);
        $pdf->Ln(3);

        // Line table
        $pdf->SetFont($font, 'B', 9);
        $pdf->Cell(15, 7, '#', 1, 0, 'C');
        $pdf->Cell(135, 7, 'Description', 1, 0, 'L');
        $pdf->Cell(36, 7, 'Amount', 1, 1, 'R');

        $pdf->SetFont($font, '', 9);
        foreach ($creditNote->items->sortBy('sequence_no') as $item) {
            $pdf->Cell(15, 6, (string) $item->sequence_no, 1, 0, 'C');
            $pdf->Cell(135, 6, self::clip($item->description ?? '', 90), 1, 0, 'L');
            $pdf->Cell(36, 6, number_format((float) $item->amount, 2), 1, 1, 'R');
        }

        // Total
        $pdf->SetFont($font, 'B', 9);
        $pdf->Cell(150, 7, 'TOTAL', 1, 0, 'R');
        $pdf->Cell(36, 7, number_format((float) $creditNote->total_amount, 2), 1, 1, 'R');

        return $pdf->Output('S');
    }

    private static function field($pdf, string $l1, string $v1, string $l2, string $v2): void
    {
        $pdf->SetFont('GeistMono', 'B', 10);
        $pdf->Cell(28, 6, $l1, 0, 0, 'L');
        $pdf->SetFont('GeistMono', '', 10);
        $pdf->Cell(65, 6, self::clip($v1, 40), 0, 0, 'L');
        $pdf->SetFont('GeistMono', 'B', 10);
        $pdf->Cell(28, 6, $l2, 0, 0, 'L');
        $pdf->SetFont('GeistMono', '', 10);
        $pdf->Cell(0, 6, self::clip($v2, 30), 0, 1, 'L');
    }

    private static function clip(string $text, int $max): string
    {
        return mb_strlen($text) > $max ? mb_substr($text, 0, $max - 1).'…' : $text;
    }
}
