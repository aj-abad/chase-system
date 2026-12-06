<?php

namespace App\Services;

use App\Models\Voucher;
use App\Services\Pdf\PdfFactory;

/**
 * Disbursement-voucher document PDF (A4 portrait) via the shared FPDF factory.
 * Header block + GL distribution table (debit/credit) + payable summary, mirroring
 * the legacy voucher form. The separate bank-check layout (amount-in-words,
 * MDYNUMERIC date, printed_check bump) is a presentation follow-up.
 */
class VoucherPdfService
{
    public static function generate(Voucher $voucher): string
    {
        $voucher->loadMissing(['vendor', 'accounts', 'deductions', 'adjustments']);

        $pdf = PdfFactory::makeA4Portrait();
        $font = 'GeistMono';

        $pdf->SetFont($font, 'B', 16);
        $pdf->Cell(0, 8, 'DISBURSEMENT VOUCHER', 0, 1, 'C');
        $pdf->SetFont($font, '', 9);
        $pdf->Cell(0, 5, 'Chase Distribution Incorporated', 0, 1, 'C');
        $pdf->Ln(4);

        $payTo = $voucher->pay_to ?: ($voucher->vendor->name ?? '');
        $pdf->SetFont($font, '', 10);
        self::field($pdf, 'Voucher', $voucher->voucher_code ?? (string) $voucher->legacy_voucher_no, 'Date', (string) ($voucher->date ?? ''));
        self::field($pdf, 'Pay to', $payTo, 'Status', (string) $voucher->doc_status_name);
        self::field($pdf, 'Check No.', (string) ($voucher->check_no ?? ''), 'Bank', (string) ($voucher->check_bank ?? ''));
        if ($voucher->particulars) {
            $pdf->SetFont($font, 'B', 10);
            $pdf->Cell(28, 6, 'Particulars', 0, 0, 'L');
            $pdf->SetFont($font, '', 10);
            $pdf->MultiCell(0, 6, (string) $voucher->particulars);
        }
        $pdf->Ln(2);

        // GL distribution
        $pdf->SetFont($font, 'B', 9);
        $pdf->Cell(40, 7, 'Account', 1, 0, 'L');
        $pdf->Cell(86, 7, 'Particulars', 1, 0, 'L');
        $pdf->Cell(30, 7, 'Debit', 1, 0, 'R');
        $pdf->Cell(30, 7, 'Credit', 1, 1, 'R');

        $pdf->SetFont($font, '', 9);
        $totalDebit = 0.0;
        $totalCredit = 0.0;
        foreach ($voucher->accounts as $line) {
            $totalDebit += (float) $line->debit;
            $totalCredit += (float) $line->credit;
            $pdf->Cell(40, 6, self::clip($line->account_code ?? '', 24), 1, 0, 'L');
            $pdf->Cell(86, 6, self::clip($line->particulars ?? '', 56), 1, 0, 'L');
            $pdf->Cell(30, 6, number_format((float) $line->debit, 2), 1, 0, 'R');
            $pdf->Cell(30, 6, number_format((float) $line->credit, 2), 1, 1, 'R');
        }

        $pdf->SetFont($font, 'B', 9);
        $pdf->Cell(126, 7, 'TOTAL', 1, 0, 'R');
        $pdf->Cell(30, 7, number_format($totalDebit, 2), 1, 0, 'R');
        $pdf->Cell(30, 7, number_format($totalCredit, 2), 1, 1, 'R');
        $pdf->Ln(3);

        // Payable summary (of_computeinvoice)
        self::summary($pdf, 'Invoice amount', $voucher->invoice_amount);
        self::summary($pdf, 'Less: deductions', $voucher->deduction_amount);
        self::summary($pdf, 'Add: adjustments', $voucher->adjustment_amount);
        self::summary($pdf, 'Less: EWT', $voucher->ewt_amount);
        $pdf->SetFont($font, 'B', 10);
        self::summary($pdf, 'NET PAYABLE', $voucher->amount, true);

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

    private static function clip(string $text, int $max): string
    {
        return mb_strlen($text) > $max ? mb_substr($text, 0, $max - 1).'…' : $text;
    }
}
