<?php

namespace App\Services;

use App\Models\CashierSwitching;
use App\Services\Pdf\PdfFactory;
use FPDF;

/**
 * The Cashier Switching Slip (legacy ReportsSW / TPRX035) — A4 portrait.
 *
 * The document a customer signs when an instrument is exchanged at the counter:
 * what came back, what replaced it, and the difference between the two. The
 * withdrawn and replacement blocks are printed side by side rather than as a
 * list, because the whole point of the paper is that the two are compared.
 */
class CashierSwitchingPdfService
{
    private const FONT = 'GeistMono';

    public static function generate(CashierSwitching $sw, bool $isReprint = false): string
    {
        $sw->loadMissing('customer:id,name,code');

        $pdf = PdfFactory::makeA4Portrait();

        $pdf->SetFont(self::FONT, 'B', 16);
        $pdf->Cell(0, 8, 'CASHIER SWITCHING SLIP', 0, 1, 'C');
        $pdf->SetFont(self::FONT, '', 9);
        $pdf->Cell(0, 5, 'Chase Distribution Incorporated', 0, 1, 'C');

        if ($isReprint) {
            $pdf->SetFont(self::FONT, 'B', 10);
            $pdf->Cell(0, 6, '*** REPRINT ***', 0, 1, 'C');
        }
        $pdf->Ln(3);

        $pdf->SetFont(self::FONT, '', 10);
        self::field($pdf, 'SW No.', str_pad((string) $sw->id, 10, '0', STR_PAD_LEFT),
            'Date', self::fmtDate($sw->doc_date));
        self::field($pdf, 'Customer', (string) ($sw->customer->name ?? ''),
            'Status', (string) $sw->doc_status_name);
        if ($sw->remarks) {
            self::field($pdf, 'Remarks', (string) $sw->remarks, '', '');
        }
        $pdf->Ln(3);

        self::instrumentBlock($pdf, 'WITHDRAWN', [
            'Type' => (string) ($sw->withdrawn_type ?? ''),
            'Check No.' => (string) ($sw->withdrawn_check_no ?? ''),
            'Check Date' => self::fmtDate($sw->withdrawn_check_date),
            'Bank' => (string) ($sw->withdrawn_bank ?? ''),
            'Class' => (string) ($sw->withdrawn_check_class ?? ''),
            'Amount' => number_format((float) $sw->withdrawn_amount, 2),
        ]);

        self::instrumentBlock($pdf, 'REPLACEMENT', [
            'Type' => (string) ($sw->replacement_type ?? ''),
            'Check No.' => (string) ($sw->replacement_check_no ?? ''),
            'Check Date' => self::fmtDate($sw->replacement_check_date),
            'Bank' => (string) ($sw->replacement_bank ?? ''),
            'Class' => (string) ($sw->replacement_check_class ?? ''),
            'Amount' => number_format((float) $sw->replacement_amount, 2),
        ]);

        // The difference is the figure the counter argues about, so it is
        // printed even when it is zero.
        $difference = round((float) $sw->replacement_amount - (float) $sw->withdrawn_amount, 2);
        $pdf->Ln(2);
        $pdf->SetFont(self::FONT, 'B', 10);
        $pdf->Cell(120, 8, 'DIFFERENCE (replacement less withdrawn)', 1, 0, 'R');
        $pdf->Cell(66, 8, number_format($difference, 2), 1, 1, 'R');

        if ($sw->deposit_doc_no) {
            $pdf->SetFont(self::FONT, '', 9);
            $pdf->Ln(2);
            $pdf->Cell(0, 5, 'Replacement deposited — doc #'.$sw->deposit_doc_no.' on '.self::fmtDate($sw->deposit_date), 0, 1, 'L');
        }

        $pdf->Ln(12);
        $pdf->SetFont(self::FONT, '', 9);
        $pdf->Cell(62, 5, '____________________', 0, 0, 'C');
        $pdf->Cell(62, 5, '____________________', 0, 0, 'C');
        $pdf->Cell(62, 5, '____________________', 0, 1, 'C');
        $pdf->Cell(62, 4, 'Customer', 0, 0, 'C');
        $pdf->Cell(62, 4, 'Cashier', 0, 0, 'C');
        $pdf->Cell(62, 4, 'Approved by', 0, 1, 'C');

        return $pdf->Output('S');
    }

    /** @param array<string, string> $fields */
    private static function instrumentBlock(FPDF $pdf, string $title, array $fields): void
    {
        $pdf->SetFont(self::FONT, 'B', 10);
        $pdf->Cell(186, 7, $title, 1, 1, 'L');

        $pdf->SetFont(self::FONT, '', 9);
        foreach ($fields as $label => $value) {
            $pdf->Cell(40, 6, $label, 1, 0, 'L');
            $pdf->Cell(146, 6, self::clip($value, 80), 1, 1, 'L');
        }
        $pdf->Ln(2);
    }

    private static function field(FPDF $pdf, string $l1, string $v1, string $l2, string $v2): void
    {
        $pdf->SetFont(self::FONT, 'B', 10);
        $pdf->Cell(28, 6, $l1, 0, 0, 'L');
        $pdf->SetFont(self::FONT, '', 10);
        $pdf->Cell(65, 6, self::clip($v1, 40), 0, 0, 'L');
        $pdf->SetFont(self::FONT, 'B', 10);
        $pdf->Cell(28, 6, $l2, 0, 0, 'L');
        $pdf->SetFont(self::FONT, '', 10);
        $pdf->Cell(0, 6, self::clip($v2, 30), 0, 1, 'L');
    }

    private static function fmtDate($date): string
    {
        return $date ? $date->format('m/d/Y') : '';
    }

    private static function clip(string $value, int $max): string
    {
        return mb_strlen($value) > $max ? mb_substr($value, 0, $max - 1).'.' : $value;
    }
}
