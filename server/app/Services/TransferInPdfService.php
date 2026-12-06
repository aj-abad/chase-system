<?php

namespace App\Services;

use App\Models\TransferIn;
use App\Services\Pdf\PdfFactory;

/**
 * Placeholder Transfer In PDF.
 *
 * Stands in for the full legacy print layout so the print action is wired
 * end-to-end. Replace {@see generate()} with the real itemised layout when the
 * format is finalised.
 */
class TransferInPdfService
{
    private const FONT = 'GeistMono';

    public static function generate(TransferIn $ti): string
    {
        $pdf = PdfFactory::makeA4Portrait([
            'margin_x' => 12,
            'margin_top' => 12,
            'font_family' => self::FONT,
        ]);

        $docNo = str_pad((string) ($ti->id), 10, '0', STR_PAD_LEFT);
        $pdf->SetTitle("Transfer In #$docNo");

        $pdf->SetFont(self::FONT, 'B', 12);
        $pdf->Cell(0, 8, 'CHASE MEGA DISTRIBUTION', 0, 1);
        $pdf->SetFont(self::FONT, 'B', 10);
        $pdf->Cell(0, 6, 'TRANSFER IN NO.: '.$docNo, 0, 1);
        $pdf->Ln(2);

        $pdf->SetFont(self::FONT, '', 9);
        $date = $ti->doc_date ? date('m/d/Y', strtotime((string) $ti->doc_date)) : '';
        $pdf->Cell(0, 5, 'Location: '.self::ascii($ti->location ?? ''), 0, 1);
        $pdf->Cell(0, 5, 'Date:     '.$date, 0, 1);
        $pdf->Cell(0, 5, 'Status:   '.($ti->doc_status_name ?? ''), 0, 1);
        $pdf->Ln(6);

        $pdf->SetFont(self::FONT, '', 8);
        $pdf->MultiCell(0, 5, 'Placeholder document — the full transfer-in print layout is pending.', 0, 'L');

        return $pdf->Output('S');
    }

    /** Strip non-ASCII characters that FPDF can't render. */
    private static function ascii(string $text): string
    {
        return PdfFactory::text($text);
    }
}
