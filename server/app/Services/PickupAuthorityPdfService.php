<?php

namespace App\Services;

use App\Models\PickupAuthority;
use App\Services\Pdf\PdfFactory;

/**
 * Placeholder Pickup Authority (PA) PDF.
 *
 * Stands in for the full legacy print layout so the print action is wired
 * end-to-end. Replace {@see generate()} with the real itemised layout when the
 * format is finalised.
 */
class PickupAuthorityPdfService
{
    private const FONT = 'GeistMono';

    public static function generate(PickupAuthority $pa): string
    {
        $pa->loadMissing(['customer']);

        $pdf = PdfFactory::makeA4Portrait([
            'margin_x' => 12,
            'margin_top' => 12,
            'font_family' => self::FONT,
        ]);

        $docNo = str_pad((string) ($pa->id), 10, '0', STR_PAD_LEFT);
        $pdf->SetTitle("Pickup Authority #$docNo");

        $pdf->SetFont(self::FONT, 'B', 12);
        $pdf->Cell(0, 8, 'CHASE MEGA DISTRIBUTION', 0, 1);
        $pdf->SetFont(self::FONT, 'B', 10);
        $pdf->Cell(0, 6, 'PICKUP AUTHORITY NO.: '.$docNo, 0, 1);
        $pdf->Ln(2);

        $pdf->SetFont(self::FONT, '', 9);
        $name = $pa->customer?->name ?? '';
        $date = $pa->cm_date ? date('m/d/Y', strtotime((string) $pa->cm_date)) : '';
        $pdf->Cell(0, 5, 'Customer: '.self::ascii($name), 0, 1);
        $pdf->Cell(0, 5, 'Date:     '.$date, 0, 1);
        $pdf->Cell(0, 5, 'Status:   '.($pa->doc_status_name ?? ''), 0, 1);
        $pdf->Cell(0, 5, 'Amount:   '.number_format((float) ($pa->cm_amount ?? 0), 2), 0, 1);
        $pdf->Ln(6);

        $pdf->SetFont(self::FONT, '', 8);
        $pdf->MultiCell(0, 5, 'Placeholder document — the full pickup-authority print layout is pending.', 0, 'L');

        return $pdf->Output('S');
    }

    /** Strip non-ASCII characters that FPDF can't render. */
    private static function ascii(string $text): string
    {
        return PdfFactory::text($text);
    }
}
