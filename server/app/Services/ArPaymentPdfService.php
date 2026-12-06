<?php

namespace App\Services;

use App\Models\ArPayment;
use App\Services\Pdf\PdfFactory;

/**
 * AR-payment (collection) document PDF (A4 portrait) via the shared FPDF factory.
 * Header block + per-invoice settlement table (cash/check/CM/CN/partial) +
 * reconciliation summary, mirroring the legacy ARP1/ARP2 collection form.
 */
class ArPaymentPdfService
{
    public static function generate(ArPayment $arp): string
    {
        $arp->loadMissing(['items', 'arLedger', 'remittance']);

        $pdf = PdfFactory::makeA4Portrait(['margin_x' => 10]);
        $font = 'GeistMono';

        $pdf->SetFont($font, 'B', 16);
        $pdf->Cell(0, 8, 'AR COLLECTION PAYMENT', 0, 1, 'C');
        $pdf->SetFont($font, '', 9);
        $pdf->Cell(0, 5, 'Chase Distribution Incorporated', 0, 1, 'C');
        $pdf->Ln(4);

        $docNo = str_pad((string) ($arp->id), 10, '0', STR_PAD_LEFT);
        $pdf->SetFont($font, '', 10);
        self::field($pdf, 'ARP No.', $docNo, 'Date', (string) ($arp->doc_date?->format('Y-m-d') ?? ''));
        self::field($pdf, 'Collector', (string) ($arp->collector_code ?? ''), 'A.O.', (string) ($arp->ao_code ?? ''));
        self::field($pdf, 'AR Ledger', (string) ($arp->arl_doc ?? $arp->ar_ledger_id ?? ''), 'Remittance', (string) ($arp->rs_doc ?? ''));
        self::field($pdf, 'Status', (string) $arp->status, '', '');
        $pdf->Ln(2);

        // Settlement table
        $pdf->SetFont($font, 'B', 8);
        $pdf->Cell(30, 7, 'SI No.', 1, 0, 'L');
        $pdf->Cell(46, 7, 'Customer', 1, 0, 'L');
        $pdf->Cell(24, 7, 'Gross', 1, 0, 'R');
        $pdf->Cell(22, 7, 'Cash', 1, 0, 'R');
        $pdf->Cell(22, 7, 'Check', 1, 0, 'R');
        $pdf->Cell(18, 7, 'CM', 1, 0, 'R');
        $pdf->Cell(18, 7, 'CN', 1, 0, 'R');
        $pdf->Cell(20, 7, 'Partial', 1, 1, 'R');

        $pdf->SetFont($font, '', 8);
        foreach ($arp->items as $line) {
            $cust = trim(($line->customer_code ?? '').' '.($line->company ?? ''));
            $pdf->Cell(30, 6, self::clip((string) ($line->si_number ?? ''), 18), 1, 0, 'L');
            $pdf->Cell(46, 6, self::clip($cust, 30), 1, 0, 'L');
            $pdf->Cell(24, 6, self::num($line->gross_amount), 1, 0, 'R');
            $pdf->Cell(22, 6, self::num($line->cash_amount), 1, 0, 'R');
            $pdf->Cell(22, 6, self::num($line->check_amount), 1, 0, 'R');
            $pdf->Cell(18, 6, self::num($line->cm_amount), 1, 0, 'R');
            $pdf->Cell(18, 6, self::num($line->cn_amount), 1, 0, 'R');
            $pdf->Cell(20, 6, self::num($line->partial_amount), 1, 1, 'R');
        }

        $pdf->SetFont($font, 'B', 8);
        $pdf->Cell(76, 7, 'TOTAL', 1, 0, 'R');
        $pdf->Cell(24, 7, self::num($arp->amount_arl), 1, 0, 'R');
        $pdf->Cell(22, 7, self::num($arp->pay_cash), 1, 0, 'R');
        $pdf->Cell(22, 7, self::num($arp->pay_check), 1, 0, 'R');
        $pdf->Cell(18, 7, self::num($arp->pay_cm), 1, 0, 'R');
        $pdf->Cell(18, 7, self::num($arp->pay_cn), 1, 0, 'R');
        $pdf->Cell(20, 7, self::num($arp->amount_ar), 1, 1, 'R');
        $pdf->Ln(3);

        // Reconciliation summary
        self::summary($pdf, 'AR Ledger total', $arp->amount_arl);
        self::summary($pdf, 'Total paid', $arp->amount_paid);
        self::summary($pdf, 'Remittance total', $arp->amount_rs);
        self::summary($pdf, 'Offset (RS - paid)', $arp->offset_total);
        $pdf->SetFont($font, 'B', 10);
        self::summary($pdf, 'AR REMAINING', $arp->amount_ar, true);

        return $pdf->Output('S');
    }

    private static function field($pdf, string $l1, string $v1, string $l2, string $v2): void
    {
        $pdf->SetFont('GeistMono', 'B', 10);
        $pdf->Cell(26, 6, $l1, 0, 0, 'L');
        $pdf->SetFont('GeistMono', '', 10);
        $pdf->Cell(70, 6, self::clip($v1, 42), 0, 0, 'L');
        $pdf->SetFont('GeistMono', 'B', 10);
        $pdf->Cell(26, 6, $l2, 0, 0, 'L');
        $pdf->SetFont('GeistMono', '', 10);
        $pdf->Cell(0, 6, self::clip($v2, 30), 0, 1, 'L');
    }

    private static function summary($pdf, string $label, $value, bool $bold = false): void
    {
        $pdf->SetFont('GeistMono', $bold ? 'B' : '', 10);
        $pdf->Cell(160, 6, $label, 0, 0, 'R');
        $pdf->Cell(30, 6, self::num($value), 0, 1, 'R');
    }

    private static function num($value): string
    {
        return number_format((float) $value, 2);
    }

    private static function clip(string $text, int $max): string
    {
        $text = PdfFactory::text($text);

        return mb_strlen($text) > $max ? mb_substr($text, 0, $max - 1).'…' : $text;
    }
}
