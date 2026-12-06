<?php

namespace App\Services;

use App\Models\CreditMemo;
use App\Models\DispatchClearing;
use App\Services\Pdf\PdfFactory;
use FPDF;

/**
 * The DISPATCH CLEARING SUMMARY (legacy TDO ReportTDOSummary), laid out as
 * the SME's 7-7 samples show it: the header box (team leader, WRR, RS, doc
 * no/date), the PAYMENT LIST of settled invoices with the credit memos
 * applied under each, the A.R. LIST of what moves to the A/R list, and the
 * DOCUMENT SUMMARY that foots WRR against RS, A/R and the offset.
 */
class DispatchClearingPdfService
{
    private const FONT = 'GeistMono';

    private const ROW_H = 5;

    /** PAYMENT LIST columns, 186mm across. */
    private const PAY_COLS = ['si' => 26, 'customer' => 78, 'cash' => 28, 'cn' => 26, 'cm' => 28];

    /** A.R. LIST columns. */
    private const AR_COLS = ['si' => 26, 'customer' => 118, 'amount' => 42];

    /** Where the page runs out and a table continues on the next. */
    private const PAGE_BOTTOM = 270;

    public static function generate(DispatchClearing $dc): string
    {
        $dc->loadMissing(['items.creditNotes.creditNote:id,legacy_doc_no', 'teamLeader']);

        $pdf = PdfFactory::makeA4Portrait([
            'margin_x' => 12,
            'margin_top' => 12,
            'auto_page_break' => false,
            'font_family' => self::FONT,
        ]);
        $pdf->SetTitle('Dispatch Clearing Summary #'.self::docNo($dc->id));

        self::renderHeader($pdf, $dc);

        $settled = $dc->items->where('ar_type', '!=', '1')->values();
        $ar = $dc->items->where('ar_type', '1')->values();

        // The credit memos behind each settled invoice's CM amount, by SI.
        $cmsBySi = CreditMemo::whereIn('si_number', $settled->pluck('si_number')->filter()->all())
            ->where('cm_amount', '>', 0)
            ->orderBy('id')
            ->get(['id', 'si_number', 'cm_amount'])
            ->groupBy('si_number');

        self::renderPaymentList($pdf, $settled, $cmsBySi);
        self::renderArList($pdf, $ar);
        self::renderSummary($pdf, $dc);

        return $pdf->Output('S');
    }

    private static function renderHeader(FPDF $pdf, DispatchClearing $dc): void
    {
        $pdf->SetFont(self::FONT, 'B', 16);
        $pdf->Cell(0, 8, 'DISPATCH CLEARING SUMMARY', 0, 1, 'C');
        $pdf->SetFont(self::FONT, '', 9);
        $pdf->Cell(0, 5, 'Chase Distribution Incorporated', 0, 1, 'C');

        if (PdfFactory::isReprint($dc)) {
            $pdf->SetFont(self::FONT, 'B', 11);
            $pdf->Cell(0, 6, '*** REPRINT ***', 0, 1, 'C');
        }
        $pdf->Ln(3);

        $lead = trim(($dc->teamLeader?->code ?? '').'  '.($dc->teamLeader?->name ?? $dc->team_lead_name ?? ''));

        // The boxed header the legacy report prints: who, which WRR and RS, and
        // the document's own number and date.
        $x = $pdf->GetX();
        $y = $pdf->GetY();
        $pdf->SetFont(self::FONT, '', 9);
        $pdf->Cell(28, 6, 'Team Leader:', 0, 0);
        $pdf->Cell(66, 6, self::ascii(self::clip($lead, 38)), 0, 0);
        $pdf->Cell(22, 6, 'WRR No.:', 0, 0);
        $pdf->Cell(26, 6, $dc->wrr_doc ? self::docNo($dc->wrr_doc) : '', 0, 0);
        $pdf->Cell(20, 6, 'Doc. No.:', 0, 0);
        $pdf->Cell(24, 6, self::docNo($dc->id), 0, 1);
        $pdf->Cell(28, 6, '', 0, 0);
        $pdf->Cell(66, 6, '', 0, 0);
        $pdf->Cell(22, 6, 'RS No.:', 0, 0);
        $pdf->Cell(26, 6, $dc->rs_doc ? self::docNo($dc->rs_doc) : '', 0, 0);
        $pdf->Cell(20, 6, 'Doc. Date:', 0, 0);
        $pdf->Cell(24, 6, self::date($dc->doc_date), 0, 1);
        $pdf->Rect($x, $y, 186, 12);
        $pdf->Ln(4);
    }

    private static function renderPaymentList(FPDF $pdf, $lines, $cmsBySi): void
    {
        $c = self::PAY_COLS;
        $head = function () use ($pdf, $c) {
            $pdf->SetFont(self::FONT, 'B', 9);
            $pdf->Cell(0, 6, 'PAYMENT LIST', 0, 1);
            $pdf->SetFont(self::FONT, 'B', 8);
            $pdf->Cell($c['si'], self::ROW_H, 'Sales Invoice', 'TB', 0);
            $pdf->Cell($c['customer'], self::ROW_H, 'Customer', 'TB', 0);
            $pdf->Cell($c['cash'], self::ROW_H, 'Cash/Check', 'TB', 0, 'R');
            $pdf->Cell($c['cn'], self::ROW_H, 'CN Amount', 'TB', 0, 'R');
            $pdf->Cell($c['cm'], self::ROW_H, 'CM Amount', 'TB', 1, 'R');
        };
        $head();

        $totCash = 0.0;
        $totCn = 0.0;
        $totCm = 0.0;
        $pdf->SetFont(self::FONT, '', 8);
        foreach ($lines as $line) {
            $cash = (float) $line->cash_amount + (float) $line->check_amount;
            $cms = $cmsBySi[$line->si_number] ?? collect();
            $cns = $line->creditNotes ?? collect();
            self::pageBreak($pdf, self::ROW_H * (1 + $cms->count() + $cns->count()), $head);

            $pdf->Cell($c['si'], self::ROW_H, self::docNo($line->si_number), 0, 0);
            $pdf->Cell($c['customer'], self::ROW_H, self::ascii(self::clip((string) ($line->company ?? $line->customer_code ?? ''), 44)), 0, 0);
            $pdf->Cell($c['cash'], self::ROW_H, self::num($cash, true), 0, 0, 'R');
            $pdf->Cell($c['cn'], self::ROW_H, self::num($line->cn_amount, true), 0, 0, 'R');
            $pdf->Cell($c['cm'], self::ROW_H, self::num($line->cm_amount, true), 0, 1, 'R');

            // The credit memos that make up the CM amount, under the invoice.
            $pdf->SetFont(self::FONT, '', 7);
            foreach ($cms as $cm) {
                $pdf->Cell($c['si'], 4, '', 0, 0);
                $pdf->Cell($c['customer'], 4, '   CM# '.self::docNo($cm->id).'   '.self::num($cm->cm_amount), 0, 1);
            }
            foreach ($cns as $app) {
                $pdf->Cell($c['si'], 4, '', 0, 0);
                $pdf->Cell($c['customer'], 4, '   CN# '.($app->creditNote?->legacy_doc_no ?? $app->credit_note_id).'   '.self::num($app->amount), 0, 1);
            }
            $pdf->SetFont(self::FONT, '', 8);

            $totCash += $cash;
            $totCn += (float) $line->cn_amount;
            $totCm += (float) $line->cm_amount;
        }

        self::pageBreak($pdf, self::ROW_H + 4, $head);
        $pdf->SetFont(self::FONT, 'B', 8);
        $pdf->Cell($c['si'] + $c['customer'], self::ROW_H, 'PAYMENT TOTAL', 'TB', 0);
        $pdf->Cell($c['cash'], self::ROW_H, self::num($totCash, true), 'TB', 0, 'R');
        $pdf->Cell($c['cn'], self::ROW_H, self::num($totCn, true), 'TB', 0, 'R');
        $pdf->Cell($c['cm'], self::ROW_H, self::num($totCm, true), 'TB', 1, 'R');
        $pdf->Ln(4);
    }

    private static function renderArList(FPDF $pdf, $lines): void
    {
        $c = self::AR_COLS;
        $head = function () use ($pdf, $c) {
            $pdf->SetFont(self::FONT, 'B', 9);
            $pdf->Cell(0, 6, 'A.R. LIST', 0, 1);
            $pdf->SetFont(self::FONT, 'B', 8);
            $pdf->Cell($c['si'], self::ROW_H, 'Sales Invoice', 'TB', 0);
            $pdf->Cell($c['customer'], self::ROW_H, 'Customer', 'TB', 0);
            $pdf->Cell($c['amount'], self::ROW_H, 'Amount', 'TB', 1, 'R');
        };
        self::pageBreak($pdf, self::ROW_H * 4, $head, true);
        $head();

        $total = 0.0;
        $pdf->SetFont(self::FONT, '', 8);
        foreach ($lines as $line) {
            // The invoice's net goes to A/R. Not the line's unassigned figure:
            // on migrated lines legacy UNASSIGNEDAMT is a 1.00 flag (144,848 of
            // 211,894 A/R lines), and the header's amount_ar is the net.
            $amount = round((float) $line->gross_amount - (float) $line->cm_amount - (float) $line->cn_amount, 2);
            self::pageBreak($pdf, self::ROW_H, $head);
            $pdf->Cell($c['si'], self::ROW_H, self::docNo($line->si_number), 0, 0);
            $pdf->Cell($c['customer'], self::ROW_H, self::ascii(self::clip((string) ($line->company ?? $line->customer_code ?? ''), 60)), 0, 0);
            $pdf->Cell($c['amount'], self::ROW_H, self::num($amount), 0, 1, 'R');
            $total += $amount;
        }

        self::pageBreak($pdf, self::ROW_H + 4, $head);
        $pdf->SetFont(self::FONT, 'B', 8);
        $pdf->Cell($c['si'] + $c['customer'], self::ROW_H, 'A.R. TOTAL', 'TB', 0);
        $pdf->Cell($c['amount'], self::ROW_H, self::num($total), 'TB', 1, 'R');
        $pdf->Ln(4);
    }

    private static function renderSummary(FPDF $pdf, DispatchClearing $dc): void
    {
        self::pageBreak($pdf, 40, null, true);

        $pdf->SetFont(self::FONT, 'B', 9);
        $pdf->Cell(0, 6, 'DOCUMENT SUMMARY', 0, 1);

        $x = $pdf->GetX();
        $y = $pdf->GetY();
        $pdf->SetFont(self::FONT, '', 8);

        // Three columns as the legacy summary lays them out: what was
        // dispatched and remitted; how the remittance was tendered; what went
        // to A/R and what is left over.
        $rows = [
            [['WRR Amount:', $dc->amount_wrr], ['CASH', $dc->rs_cash], ['AR Total:', $dc->amount_ar]],
            [['RS Amount:', $dc->amount_rs], ['CHEQUE', $dc->rs_check], ['OFFSET TOTAL:', $dc->offset_total]],
            [['RCM Amount:', $dc->amount_rcm], ['CM', $dc->amount_cm], null],
            [null, ['CN', $dc->amount_cn], null],
        ];
        foreach ($rows as $row) {
            foreach ($row as $i => $cell) {
                [$label, $value] = $cell ?? ['', null];
                $pdf->Cell($i === 1 ? 20 : 30, self::ROW_H, $label, 0, 0);
                $pdf->Cell($i === 1 ? 30 : 32, self::ROW_H, $value === null ? '' : self::num($value, true), 0, 0, 'R');
            }
            $pdf->Ln(self::ROW_H);
        }
        $pdf->Rect($x, $y, 186, self::ROW_H * count($rows) + 2);
    }

    /**
     * Start a new page when `$need` mm will not fit, re-printing the table
     * head so a continued list is still labelled. `$keepTogether` starts a
     * fresh page for a block that should not open at the very bottom.
     */
    private static function pageBreak(FPDF $pdf, float $need, ?callable $head, bool $keepTogether = false): void
    {
        if ($pdf->GetY() + $need <= self::PAGE_BOTTOM) {
            return;
        }
        $pdf->AddPage();
        if ($head && ! $keepTogether) {
            $head();
            $pdf->SetFont(self::FONT, '', 8);
        }
    }

    private static function docNo(int|string|null $n): string
    {
        return $n === null || $n === '' ? '' : str_pad((string) $n, 10, '0', STR_PAD_LEFT);
    }

    private static function date($d): string
    {
        return $d ? (is_string($d) ? $d : $d->format('m/d/Y')) : '';
    }

    /** A number, or nothing for zero when `$blankZero` — the legacy summary leaves unused figures empty. */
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
