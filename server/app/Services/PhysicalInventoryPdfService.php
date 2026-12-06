<?php

namespace App\Services;

use App\Models\PhysicalInventory;
use App\Services\Pdf\PdfFactory;

/**
 * Placeholder Physical Inventory PDF.
 *
 * Stands in for the full legacy print layout so the print action is wired
 * end-to-end. Replace {@see generate()} with the real itemised count sheet
 * (system qty / counted / variance columns) when the format is finalised.
 */
class PhysicalInventoryPdfService
{
    private const FONT = 'GeistMono';

    public static function generate(PhysicalInventory $pi): string
    {
        $pdf = PdfFactory::makeA4Portrait([
            'margin_x' => 12,
            'margin_top' => 12,
            'font_family' => self::FONT,
        ]);

        $docNo = str_pad((string) ($pi->id), 10, '0', STR_PAD_LEFT);
        $pdf->SetTitle("Physical Inventory #$docNo");

        $pdf->SetFont(self::FONT, 'B', 12);
        $pdf->Cell(0, 8, 'CHASE MEGA DISTRIBUTION', 0, 1);
        $pdf->SetFont(self::FONT, 'B', 10);
        $pdf->Cell(0, 6, 'PHYSICAL INVENTORY NO.: '.$docNo, 0, 1);
        $pdf->Ln(2);

        $pdf->SetFont(self::FONT, '', 9);
        $date = $pi->doc_date ? date('m/d/Y', strtotime((string) $pi->doc_date)) : '';
        $pdf->Cell(0, 5, 'Supplier: '.self::ascii($pi->supplier?->name ?? ''), 0, 1);
        $pdf->Cell(0, 5, 'Location: '.self::ascii($pi->location ?? ''), 0, 1);
        $pdf->Cell(0, 5, 'Date:     '.$date, 0, 1);
        $pdf->Cell(0, 5, 'Status:   '.($pi->doc_status_name ?? ''), 0, 1);
        $pdf->Ln(6);

        $pdf->SetFont(self::FONT, '', 8);
        $pdf->MultiCell(0, 5, 'Placeholder document — the full physical-inventory count sheet is pending.', 0, 'L');

        return $pdf->Output('S');
    }

    /** Strip non-ASCII characters that FPDF can't render. */
    private static function ascii(string $text): string
    {
        return PdfFactory::text($text);
    }
}
