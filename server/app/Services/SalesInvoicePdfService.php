<?php

namespace App\Services;

use App\Models\SalesInvoice;
use App\Services\Pdf\PdfFactory;
use FPDF;

/**
 * Placeholder sales-invoice PDF.
 *
 * Stands in for the full legacy "SALES INVOICE" print layout so the print
 * action is wired end-to-end. Replace {@see generate()} with the real
 * itemised layout (cf. {@see OrderSlipPdfService}) when the format is finalised.
 */
class SalesInvoicePdfService
{
    private const FONT = 'GeistMono';

    public static function generate(SalesInvoice $si): string
    {
        $si->loadMissing(['customer', 'salesman', 'items.item']);

        $pdf = PdfFactory::makeA4Portrait([
            'margin_x' => 12,
            'margin_top' => 12,
            'font_family' => self::FONT,
        ]);

        $docNo = str_pad((string) ($si->si_number ?? $si->id), 10, '0', STR_PAD_LEFT);
        $pdf->SetTitle("Sales Invoice #$docNo");

        $pdf->SetFont(self::FONT, 'B', 12);
        $pdf->Cell(0, 8, 'CHASE MEGA DISTRIBUTION', 0, 1);
        $pdf->SetFont(self::FONT, 'B', 10);
        $pdf->Cell(0, 6, 'SALES INVOICE NO.: '.$docNo, 0, 1);
        $pdf->Ln(2);

        $pdf->SetFont(self::FONT, '', 9);
        $name = $si->customer?->name ?? $si->company ?? '';
        $date = $si->si_date ? date('m/d/Y', strtotime($si->si_date)) : '';
        $pdf->Cell(0, 5, 'Sold To: '.self::ascii($name), 0, 1);
        $pdf->Cell(0, 5, 'Date:    '.$date, 0, 1);
        $pdf->Cell(0, 5, 'Status:  '.($si->doc_status_name ?? ''), 0, 1);
        $pdf->Cell(0, 5, 'Amount:  '.number_format((float) ($si->si_amount ?? 0), 2), 0, 1);
        $pdf->Ln(6);

        $pdf->SetFont(self::FONT, '', 8);
        $pdf->MultiCell(0, 5, 'Placeholder document — the full sales-invoice print layout is pending.', 0, 'L');

        return $pdf->Output('S');
    }

    /** Strip non-ASCII characters that FPDF can't render. */
    private static function ascii(string $text): string
    {
        return PdfFactory::text($text);
    }
}
