<?php

namespace App\Services;

use App\Models\Cheque;
use App\Services\Pdf\PdfFactory;

/**
 * Single-cheque register document (A4 portrait) via the shared FPDF factory:
 * identity + party + dates + amount, the clearing trail (deposit/clear/bounce)
 * and the per-invoice application table.
 */
class ChequePdfService
{
    public static function generate(Cheque $cheque): string
    {
        $cheque->loadMissing(['customer', 'applications']);

        $pdf = PdfFactory::makeA4Portrait(['margin_x' => 12]);
        $font = 'GeistMono';

        $pdf->SetFont($font, 'B', 16);
        $pdf->Cell(0, 8, 'CHEQUE', 0, 1, 'C');
        $pdf->SetFont($font, '', 9);
        $pdf->Cell(0, 5, 'Chase Distribution Incorporated', 0, 1, 'C');
        $pdf->Ln(4);

        $pdf->SetFont($font, '', 10);
        self::field($pdf, 'Cheque No.', (string) ($cheque->cheque_no ?? '—'), 'Type', (string) ($cheque->cheque_type ?? ''));
        self::field($pdf, 'Customer', (string) ($cheque->customer?->name ?? ''), 'Bank', (string) ($cheque->bank ?? ''));
        self::field($pdf, 'Cheque Date', self::date($cheque->cheque_date), 'Maturity', self::date($cheque->maturity_date));
        self::field($pdf, 'Received', self::date($cheque->received_date), 'Amount', self::num($cheque->amount));
        self::field($pdf, 'Doc Status', (string) ($cheque->doc_status_name ?? ''), 'Clearing', (string) ($cheque->status ?? ''));
        $pdf->Ln(2);

        // Clearing trail
        $pdf->SetFont($font, 'B', 10);
        $pdf->Cell(0, 6, 'Clearing', 0, 1, 'L');
        $pdf->SetFont($font, '', 10);
        self::field($pdf, 'Depository', (string) ($cheque->depository_account ?? '—'), 'Deposited', self::date($cheque->deposited_date));
        self::field($pdf, 'Cleared', self::date($cheque->cleared_date), 'Bounced', self::date($cheque->bounced_date));
        if ($cheque->bounce_reason) {
            self::field($pdf, 'Bounce Reason', (string) $cheque->bounce_reason, '', '');
        }
        $pdf->Ln(2);

        // Applications
        $pdf->SetFont($font, 'B', 10);
        $pdf->Cell(0, 6, 'Applied To', 0, 1, 'L');
        $pdf->SetFont($font, 'B', 9);
        $pdf->Cell(120, 7, 'Sales Invoice', 1, 0, 'L');
        $pdf->Cell(66, 7, 'Amount', 1, 1, 'R');
        $pdf->SetFont($font, '', 9);
        foreach ($cheque->applications as $app) {
            $pdf->Cell(120, 6, self::clip((string) ($app->si_number ?? ''), 70), 1, 0, 'L');
            $pdf->Cell(66, 6, self::num($app->amount), 1, 1, 'R');
        }
        $pdf->SetFont($font, 'B', 9);
        $pdf->Cell(120, 7, 'APPLIED TOTAL', 1, 0, 'R');
        $pdf->Cell(66, 7, self::num($cheque->applied_amount), 1, 1, 'R');

        return $pdf->Output('S');
    }

    private static function field($pdf, string $l1, string $v1, string $l2, string $v2): void
    {
        $pdf->SetFont('GeistMono', 'B', 10);
        $pdf->Cell(28, 6, $l1, 0, 0, 'L');
        $pdf->SetFont('GeistMono', '', 10);
        $pdf->Cell(68, 6, self::clip($v1, 40), 0, 0, 'L');
        $pdf->SetFont('GeistMono', 'B', 10);
        $pdf->Cell(26, 6, $l2, 0, 0, 'L');
        $pdf->SetFont('GeistMono', '', 10);
        $pdf->Cell(0, 6, self::clip($v2, 28), 0, 1, 'L');
    }

    private static function date($value): string
    {
        return $value ? $value->format('Y-m-d') : '—';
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
