<?php

namespace App\Services;

use App\Models\ArLedger;
use App\Models\SalesInvoice;
use App\Services\Pdf\PdfFactory;
use FPDF;

/**
 * The AR COLLECTION LIST (legacy ARL print), laid out as the SME's 7-7
 * sample shows it: the list number and date at the right, the collector,
 * then one row per invoice handed to them — SI no., date, A.R. code,
 * customer, amount, payments, RCM, balance — and the totals.
 */
class ArLedgerPdfService
{
    private const FONT = 'GeistMono';

    private const ROW_H = 5;

    /** 186mm across. */
    private const COLS = [
        'si' => 20, 'date' => 18, 'ar_code' => 20, 'customer' => 50,
        'amount' => 22, 'payments' => 20, 'rcm' => 14, 'balance' => 22,
    ];

    private const PAGE_BOTTOM = 272;

    public static function generate(ArLedger $arl): string
    {
        $arl->loadMissing(['items']);

        $pdf = PdfFactory::makeA4Portrait([
            'margin_x' => 12,
            'margin_top' => 12,
            'auto_page_break' => false,
            'font_family' => self::FONT,
        ]);
        $pdf->SetTitle('AR Collection List #'.self::docNo($arl->id));

        // The A.R. code lives on the invoice (set when the clearing surrendered it).
        $arCodes = SalesInvoice::whereIn('id', $arl->items->pluck('sales_invoice_id')->filter()->all())
            ->pluck('ar_code', 'id');

        self::renderHeader($pdf, $arl);
        self::renderLines($pdf, $arl, $arCodes);

        return $pdf->Output('S');
    }

    private static function renderHeader(FPDF $pdf, ArLedger $arl): void
    {
        $pdf->SetFont(self::FONT, 'B', 16);
        $pdf->Cell(0, 8, 'AR COLLECTION LIST', 0, 1, 'C');
        $pdf->SetFont(self::FONT, '', 9);
        $pdf->Cell(0, 5, 'Chase Distribution Incorporated', 0, 1, 'C');

        if (PdfFactory::isReprint($arl)) {
            $pdf->SetFont(self::FONT, 'B', 11);
            $pdf->Cell(0, 6, '*** REPRINT ***', 0, 1, 'C');
        }
        $pdf->Ln(2);

        $pdf->SetFont(self::FONT, '', 9);
        $pdf->Cell(130, 5, '', 0, 0);
        $pdf->Cell(28, 5, 'AR LIST NO:', 0, 0, 'R');
        $pdf->Cell(28, 5, self::docNo($arl->id), 0, 1, 'R');
        $pdf->Cell(130, 5, '', 0, 0);
        $pdf->Cell(56, 5, self::date($arl->posted_at ?? $arl->created_at), 0, 1, 'R');

        $collector = trim(($arl->collector_code ?? '').'  '.($arl->collector_name ?? ''));
        $pdf->SetFont(self::FONT, 'B', 9);
        $pdf->Cell(26, 6, 'COLLECTOR', 0, 0);
        $pdf->SetFont(self::FONT, '', 9);
        $pdf->Cell(0, 6, self::ascii(self::clip($collector, 60)), 0, 1);
        $pdf->Ln(2);
    }

    private static function renderLines(FPDF $pdf, ArLedger $arl, $arCodes): void
    {
        $c = self::COLS;
        $head = function () use ($pdf, $c) {
            $pdf->SetFont(self::FONT, 'B', 7);
            $pdf->Cell($c['si'], self::ROW_H, 'SI No.', 'TB', 0);
            $pdf->Cell($c['date'], self::ROW_H, 'Date', 'TB', 0);
            $pdf->Cell($c['ar_code'], self::ROW_H, 'A.R. Code', 'TB', 0);
            $pdf->Cell($c['customer'], self::ROW_H, 'Customer', 'TB', 0);
            $pdf->Cell($c['amount'], self::ROW_H, 'Amount', 'TB', 0, 'R');
            $pdf->Cell($c['payments'], self::ROW_H, 'Payments', 'TB', 0, 'R');
            $pdf->Cell($c['rcm'], self::ROW_H, 'RCM', 'TB', 0, 'R');
            $pdf->Cell($c['balance'], self::ROW_H, 'Balance', 'TB', 1, 'R');
            $pdf->SetFont(self::FONT, '', 7);
        };
        $head();

        $tot = ['amount' => 0.0, 'payments' => 0.0, 'rcm' => 0.0, 'balance' => 0.0];
        foreach ($arl->items as $line) {
            if ($pdf->GetY() + self::ROW_H > self::PAGE_BOTTOM) {
                $pdf->AddPage();
                $head();
            }
            $rcm = (float) ($line->return_amount ?? 0);
            $pdf->Cell($c['si'], self::ROW_H, self::docNo($line->si_number), 0, 0);
            $pdf->Cell($c['date'], self::ROW_H, self::date($line->si_date ?? $line->doc_date), 0, 0);
            $pdf->Cell($c['ar_code'], self::ROW_H, self::clip((string) ($arCodes[$line->sales_invoice_id] ?? ''), 12), 0, 0);
            $pdf->Cell($c['customer'], self::ROW_H, self::ascii(self::clip((string) ($line->company ?? $line->customer_code ?? ''), 30)), 0, 0);
            $pdf->Cell($c['amount'], self::ROW_H, self::num($line->si_amount), 0, 0, 'R');
            $pdf->Cell($c['payments'], self::ROW_H, self::num($line->pay_amount, true), 0, 0, 'R');
            $pdf->Cell($c['rcm'], self::ROW_H, self::num($rcm, true), 0, 0, 'R');
            $pdf->Cell($c['balance'], self::ROW_H, self::num($line->balance), 0, 1, 'R');

            $tot['amount'] += (float) $line->si_amount;
            $tot['payments'] += (float) $line->pay_amount;
            $tot['rcm'] += $rcm;
            $tot['balance'] += (float) $line->balance;
        }

        if ($pdf->GetY() + self::ROW_H + 2 > self::PAGE_BOTTOM) {
            $pdf->AddPage();
        }
        $pdf->SetFont(self::FONT, 'B', 7);
        $pdf->Cell($c['si'] + $c['date'] + $c['ar_code'] + $c['customer'], self::ROW_H, 'TOTAL', 'TB', 0, 'R');
        $pdf->Cell($c['amount'], self::ROW_H, self::num($tot['amount']), 'TB', 0, 'R');
        $pdf->Cell($c['payments'], self::ROW_H, self::num($tot['payments'], true), 'TB', 0, 'R');
        $pdf->Cell($c['rcm'], self::ROW_H, self::num($tot['rcm'], true), 'TB', 0, 'R');
        $pdf->Cell($c['balance'], self::ROW_H, self::num($tot['balance']), 'TB', 1, 'R');
    }

    private static function docNo(int|string|null $n): string
    {
        return $n === null || $n === '' ? '' : str_pad((string) $n, 10, '0', STR_PAD_LEFT);
    }

    private static function date($d): string
    {
        if (! $d) {
            return '';
        }

        return is_string($d) ? substr($d, 0, 10) : $d->format('m/d/Y');
    }

    private static function num(float|int|string|null $v, bool $blankZero = false): string
    {
        $n = (float) ($v ?? 0);
        if ($blankZero && abs($n) < 0.005) {
            return '';
        }

        return number_format($n, 2);
    }

    private static function clip(string $s, int $max): string
    {
        return mb_strlen($s) > $max ? mb_substr($s, 0, $max - 1).'.' : $s;
    }

    private static function ascii(string $text): string
    {
        return PdfFactory::text($text);
    }
}
