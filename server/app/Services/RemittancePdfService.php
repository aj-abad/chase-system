<?php

namespace App\Services;

use App\Models\PaymentRemittance;
use App\Services\Pdf\PdfFactory;

/**
 * Payment-remittance slip PDF (A4 portrait) via the shared FPDF factory.
 * Header block + cash-denomination breakdown + cheque list + cash/cheque/total
 * summary, mirroring the legacy TPRX1/TPRX2 remittance form.
 */
class RemittancePdfService
{
    public static function generate(PaymentRemittance $rs): string
    {
        $rs->loadMissing(['salesman', 'items', 'cashDenominations']);

        $pdf = PdfFactory::makeA4Portrait();
        $font = 'GeistMono';

        $pdf->SetFont($font, 'B', 16);
        $pdf->Cell(0, 8, 'PAYMENT REMITTANCE SLIP', 0, 1, 'C');
        $pdf->SetFont($font, '', 9);
        $pdf->Cell(0, 5, 'Chase Distribution Incorporated', 0, 1, 'C');
        $pdf->Ln(4);

        $docNo = str_pad((string) ($rs->id), 10, '0', STR_PAD_LEFT);
        $pdf->SetFont($font, '', 10);
        self::field($pdf, 'RS No.', $docNo, 'Date', self::fmtDate($rs->pr_date));
        self::field($pdf, 'Type', (string) $rs->rs_type, 'Status', (string) $rs->doc_status_name);
        // salesman_id is null on all legacy remittances — fall back to the
        // salesman_name snapshot (see memory project_remittance_salesman_freetext).
        $salesman = $rs->salesman->name ?? $rs->salesman_name ?? '';
        self::field($pdf, 'Salesman', (string) $salesman, 'AR Manager', (string) ($rs->ar_manager_name ?? ''));
        if ($rs->remarks) {
            self::field($pdf, 'Remarks', (string) $rs->remarks, '', '');
        }
        $pdf->Ln(2);

        // Cash denomination breakdown
        $denoms = [
            '1000' => $rs->denom_1000, '500' => $rs->denom_500, '200' => $rs->denom_200,
            '100' => $rs->denom_100, '50' => $rs->denom_50, '20' => $rs->denom_20,
            '10' => $rs->denom_10, '5' => $rs->denom_5, '1' => $rs->denom_1,
        ];
        if (array_filter($denoms) || (float) $rs->denom_coins > 0) {
            $pdf->SetFont($font, 'B', 9);
            $pdf->Cell(0, 6, 'Cash Breakdown', 0, 1, 'L');
            $pdf->SetFont($font, '', 9);
            foreach ($denoms as $face => $qty) {
                $qty = (int) $qty;
                if ($qty === 0) {
                    continue;
                }
                $pdf->Cell(30, 5, number_format((float) $face, 2), 0, 0, 'R');
                $pdf->Cell(8, 5, 'x', 0, 0, 'C');
                $pdf->Cell(16, 5, (string) $qty, 0, 0, 'R');
                $pdf->Cell(8, 5, '=', 0, 0, 'C');
                $pdf->Cell(30, 5, number_format($face * $qty, 2), 0, 1, 'R');
            }
            if ((float) $rs->denom_coins > 0) {
                $pdf->Cell(30, 5, 'Coins', 0, 0, 'R');
                $pdf->Cell(8, 5, '', 0, 0, 'C');
                $pdf->Cell(16, 5, '', 0, 0, 'R');
                $pdf->Cell(8, 5, '=', 0, 0, 'C');
                $pdf->Cell(30, 5, number_format((float) $rs->denom_coins, 2), 0, 1, 'R');
            }
            $pdf->Ln(2);
        }

        // Cheque list
        if ($rs->items->isNotEmpty()) {
            $pdf->SetFont($font, 'B', 9);
            $pdf->Cell(22, 7, 'Type', 1, 0, 'L');
            $pdf->Cell(48, 7, 'Bank', 1, 0, 'L');
            $pdf->Cell(34, 7, 'Check No.', 1, 0, 'L');
            $pdf->Cell(30, 7, 'Check Date', 1, 0, 'L');
            $pdf->Cell(32, 7, 'Amount', 1, 1, 'R');

            $pdf->SetFont($font, '', 9);
            foreach ($rs->items as $line) {
                $pdf->Cell(22, 6, self::clip((string) ($line->payment_type ?? ''), 12), 1, 0, 'L');
                $pdf->Cell(48, 6, self::clip((string) ($line->bank ?? ''), 30), 1, 0, 'L');
                $pdf->Cell(34, 6, self::clip((string) ($line->check_no ?? ''), 20), 1, 0, 'L');
                $pdf->Cell(30, 6, self::fmtDate($line->check_date), 1, 0, 'L');
                $pdf->Cell(32, 6, number_format((float) $line->amount, 2), 1, 1, 'R');
            }
            $pdf->Ln(3);
        }

        // Summary
        self::summary($pdf, 'Cash', $rs->cash);
        self::summary($pdf, 'Cheque', $rs->cheque);
        $pdf->SetFont($font, 'B', 10);
        self::summary($pdf, 'PR AMOUNT', $rs->pr_amount, true);

        if ($rs->deposit_tag) {
            $pdf->Ln(2);
            $pdf->SetFont($font, '', 9);
            $pdf->Cell(0, 5, 'Deposited — doc #'.($rs->deposit_doc_no ?? '').' on '.self::fmtDate($rs->deposit_date), 0, 1, 'L');
        }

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

    private static function summary($pdf, string $label, $value, bool $bold = false): void
    {
        $pdf->SetFont('GeistMono', $bold ? 'B' : '', 10);
        $pdf->Cell(156, 6, $label, 0, 0, 'R');
        $pdf->Cell(30, 6, number_format((float) $value, 2), 0, 1, 'R');
    }

    /** Format a date that may arrive as a Carbon instance, a raw string, or null. */
    private static function fmtDate($value): string
    {
        if (empty($value)) {
            return '';
        }
        if ($value instanceof \DateTimeInterface) {
            return $value->format('Y-m-d');
        }

        return (string) $value;
    }

    private static function clip(string $text, int $max): string
    {
        $text = PdfFactory::text($text);

        return mb_strlen($text) > $max ? mb_substr($text, 0, $max - 1).'…' : $text;
    }
}
