<?php

namespace App\Services;

use App\Models\MiscStockOut;
use App\Services\Pdf\PdfFactory;

/**
 * Placeholder Misc Stock Out PDF.
 *
 * Stands in for the full legacy print layout so the print action is wired
 * end-to-end. Replace {@see generate()} with the real itemised layout when the
 * format is finalised.
 */
class MiscStockOutPdfService
{
    private const FONT = 'GeistMono';

    public static function generate(MiscStockOut $mso): string
    {
        $pdf = PdfFactory::makeA4Portrait([
            'margin_x' => 12,
            'margin_top' => 12,
            'font_family' => self::FONT,
        ]);

        $docNo = str_pad((string) ($mso->id), 10, '0', STR_PAD_LEFT);
        $pdf->SetTitle("Misc Stock Out #$docNo");

        $pdf->SetFont(self::FONT, 'B', 12);
        $pdf->Cell(0, 8, 'CHASE MEGA DISTRIBUTION', 0, 1);
        $pdf->SetFont(self::FONT, 'B', 10);
        $pdf->Cell(0, 6, 'MISC STOCK OUT NO.: '.$docNo, 0, 1);
        $pdf->Ln(2);

        $pdf->SetFont(self::FONT, '', 9);
        $date = $mso->doc_date ? date('m/d/Y', strtotime((string) $mso->doc_date)) : '';
        $pdf->Cell(0, 5, 'Location: '.self::ascii($mso->location ?? ''), 0, 1);
        $pdf->Cell(0, 5, 'Date:     '.$date, 0, 1);
        $pdf->Cell(0, 5, 'Status:   '.($mso->doc_status_name ?? ''), 0, 1);
        $pdf->Ln(6);

        $pdf->SetFont(self::FONT, '', 8);
        $pdf->MultiCell(0, 5, 'Placeholder document — the full misc-stock-out print layout is pending.', 0, 'L');

        return $pdf->Output('S');
    }

    /** Strip non-ASCII characters that FPDF can't render. */
    private static function ascii(string $text): string
    {
        return PdfFactory::text($text);
    }
}
