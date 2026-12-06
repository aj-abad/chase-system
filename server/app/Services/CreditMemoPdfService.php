<?php

namespace App\Services;

use App\Models\CreditMemo;
use App\Services\Pdf\PdfFactory;

/**
 * Placeholder Credit Memo PDF.
 *
 * Stands in for the full legacy print layout so the print action is wired
 * end-to-end. Replace {@see generate()} with the real itemised layout when the
 * format is finalised.
 */
class CreditMemoPdfService
{
    private const FONT = 'GeistMono';

    public static function generate(CreditMemo $cm): string
    {
        $cm->loadMissing(['customer']);

        $pdf = PdfFactory::makeA4Portrait([
            'margin_x' => 12,
            'margin_top' => 12,
            'font_family' => self::FONT,
        ]);

        $docNo = str_pad((string) ($cm->id), 10, '0', STR_PAD_LEFT);
        $pdf->SetTitle("Credit Memo #$docNo");

        $pdf->SetFont(self::FONT, 'B', 12);
        $pdf->Cell(0, 8, 'CHASE MEGA DISTRIBUTION', 0, 1);
        $pdf->SetFont(self::FONT, 'B', 10);
        $pdf->Cell(0, 6, 'CREDIT MEMO NO.: '.$docNo, 0, 1);
        $pdf->Ln(2);

        $pdf->SetFont(self::FONT, '', 9);
        $name = $cm->customer?->name ?? '';
        $date = $cm->cm_date ? date('m/d/Y', strtotime((string) $cm->cm_date)) : '';
        $pdf->Cell(0, 5, 'Customer: '.self::ascii($name), 0, 1);
        $pdf->Cell(0, 5, 'Date:     '.$date, 0, 1);
        $pdf->Cell(0, 5, 'Type:     '.($cm->doc_type ?? ''), 0, 1);
        $pdf->Cell(0, 5, 'Status:   '.($cm->doc_status_name ?? ''), 0, 1);
        $pdf->Cell(0, 5, 'Amount:   '.number_format((float) ($cm->cm_amount ?? 0), 2), 0, 1);
        $pdf->Ln(6);

        $pdf->SetFont(self::FONT, '', 8);
        $pdf->MultiCell(0, 5, 'Placeholder document — the full credit-memo print layout is pending.', 0, 'L');

        return $pdf->Output('S');
    }

    /** Strip non-ASCII characters that FPDF can't render. */
    private static function ascii(string $text): string
    {
        return PdfFactory::text($text);
    }
}
