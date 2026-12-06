<?php

namespace App\Services;

use App\Models\CashierDeposit;
use App\Services\Pdf\PdfFactory;
use FPDF;

/**
 * The bank Deposit Slip (legacy ReportsDS / TPRX018) — A4 portrait.
 *
 * Two layouts behind one document, chosen by the deposit's type, because a bank
 * takes cash and cheques on different slips: a cash deposit is a note count
 * with the remittance slips it came from, a cheque deposit is the instrument
 * list the legacy report names column by column (DS No / Depository Account /
 * Class / Check No / Amount / TOTAL).
 */
class CashierDepositPdfService
{
    private const FONT = 'GeistMono';

    public static function generate(CashierDeposit $deposit, bool $isReprint = false): string
    {
        $deposit->loadMissing(['remittances.salesman:id,name,code', 'cheques.customer:id,name,code']);

        $pdf = PdfFactory::makeA4Portrait();

        self::header($pdf, $deposit, $isReprint);

        if ($deposit->deposit_type === 'Cheque') {
            $total = self::chequeTable($pdf, $deposit);
        } else {
            self::denominationBlock($pdf, $deposit);
            $total = self::remittanceTable($pdf, $deposit);
        }

        self::footer($pdf, $deposit, $total);

        return $pdf->Output('S');
    }

    private static function header(FPDF $pdf, CashierDeposit $deposit, bool $isReprint): void
    {
        $pdf->SetFont(self::FONT, 'B', 16);
        $pdf->Cell(0, 8, 'DEPOSIT SLIP', 0, 1, 'C');
        $pdf->SetFont(self::FONT, '', 9);
        $pdf->Cell(0, 5, 'Chase Distribution Incorporated', 0, 1, 'C');

        if ($isReprint) {
            $pdf->SetFont(self::FONT, 'B', 10);
            $pdf->Cell(0, 6, '*** REPRINT ***', 0, 1, 'C');
        }
        $pdf->Ln(3);

        $pdf->SetFont(self::FONT, '', 10);
        self::field($pdf, 'DS No.', str_pad((string) $deposit->id, 10, '0', STR_PAD_LEFT),
            'Date', self::fmtDate($deposit->deposit_date));
        self::field($pdf, 'Depository', (string) ($deposit->deposit_account ?? ''),
            'Class', (string) ($deposit->deposit_type ?? ''));
        self::field($pdf, 'Reference', (string) ($deposit->deposit_reference ?? ''),
            'Status', (string) $deposit->doc_status_name);
        if ($deposit->remarks) {
            self::field($pdf, 'Remarks', (string) $deposit->remarks, '', '');
        }
        $pdf->Ln(2);
    }

    /** The note count that was bundled — only meaningful on a cash deposit. */
    private static function denominationBlock(FPDF $pdf, CashierDeposit $deposit): void
    {
        $counted = array_filter(
            CashierDepositService::DENOMINATIONS,
            fn ($face) => (int) $deposit->{"denom_{$face}"} > 0,
        );
        $coins = (float) ($deposit->denom_coins ?? 0);

        if ($counted === [] && $coins <= 0) {
            return;
        }

        $pdf->SetFont(self::FONT, 'B', 9);
        $pdf->Cell(0, 6, 'Cash Breakdown', 0, 1, 'L');
        $pdf->SetFont(self::FONT, '', 9);

        foreach ($counted as $face) {
            $qty = (int) $deposit->{"denom_{$face}"};
            $pdf->Cell(30, 5, number_format((float) $face, 2), 0, 0, 'R');
            $pdf->Cell(8, 5, 'x', 0, 0, 'C');
            $pdf->Cell(16, 5, (string) $qty, 0, 0, 'R');
            $pdf->Cell(8, 5, '=', 0, 0, 'C');
            $pdf->Cell(30, 5, number_format($face * $qty, 2), 0, 1, 'R');
        }
        if ($coins > 0) {
            $pdf->Cell(30, 5, 'Coins', 0, 0, 'R');
            $pdf->Cell(32, 5, '', 0, 0, 'C');
            $pdf->Cell(30, 5, number_format($coins, 2), 0, 1, 'R');
        }
        $pdf->Ln(3);
    }

    /** Cheque-deposit lines. Returns their total. */
    private static function chequeTable(FPDF $pdf, CashierDeposit $deposit): float
    {
        $pdf->SetFont(self::FONT, 'B', 9);
        $pdf->Cell(34, 7, 'Check No.', 1, 0, 'L');
        $pdf->Cell(40, 7, 'Bank', 1, 0, 'L');
        $pdf->Cell(24, 7, 'Class', 1, 0, 'L');
        $pdf->Cell(26, 7, 'Check Date', 1, 0, 'L');
        $pdf->Cell(38, 7, 'Customer', 1, 0, 'L');
        $pdf->Cell(24, 7, 'Amount', 1, 1, 'R');

        $pdf->SetFont(self::FONT, '', 9);
        $total = 0.0;
        foreach ($deposit->cheques as $cheque) {
            $total += (float) $cheque->amount;
            $pdf->Cell(34, 6, self::clip((string) ($cheque->cheque_no ?? ''), 20), 1, 0, 'L');
            $pdf->Cell(40, 6, self::clip((string) ($cheque->bank ?? ''), 24), 1, 0, 'L');
            $pdf->Cell(24, 6, self::clip((string) ($cheque->cheque_type ?? ''), 14), 1, 0, 'L');
            $pdf->Cell(26, 6, self::fmtDate($cheque->cheque_date), 1, 0, 'L');
            $pdf->Cell(38, 6, self::clip((string) ($cheque->customer->name ?? ''), 22), 1, 0, 'L');
            $pdf->Cell(24, 6, number_format((float) $cheque->amount, 2), 1, 1, 'R');
        }

        if ($deposit->cheques->isEmpty()) {
            $pdf->Cell(186, 6, 'No cheques on this deposit.', 1, 1, 'C');
        }

        return round($total, 2);
    }

    /** Cash-deposit source slips. Returns their cash total. */
    private static function remittanceTable(FPDF $pdf, CashierDeposit $deposit): float
    {
        $pdf->SetFont(self::FONT, 'B', 9);
        $pdf->Cell(28, 7, 'RS No.', 1, 0, 'L');
        $pdf->Cell(30, 7, 'RS Date', 1, 0, 'L');
        $pdf->Cell(60, 7, 'Salesman', 1, 0, 'L');
        $pdf->Cell(34, 7, 'Cash', 1, 0, 'R');
        $pdf->Cell(34, 7, 'RS Amount', 1, 1, 'R');

        $pdf->SetFont(self::FONT, '', 9);
        $total = 0.0;
        foreach ($deposit->remittances as $rs) {
            $total += (float) $rs->cash;
            $pdf->Cell(28, 6, str_pad((string) $rs->id, 8, '0', STR_PAD_LEFT), 1, 0, 'L');
            $pdf->Cell(30, 6, self::fmtDate($rs->pr_date), 1, 0, 'L');
            // salesman_id is null on all legacy remittances — fall back to the
            // salesman_name snapshot the slip carries.
            $pdf->Cell(60, 6, self::clip((string) ($rs->salesman->name ?? $rs->salesman_name ?? ''), 36), 1, 0, 'L');
            $pdf->Cell(34, 6, number_format((float) $rs->cash, 2), 1, 0, 'R');
            $pdf->Cell(34, 6, number_format((float) $rs->pr_amount, 2), 1, 1, 'R');
        }

        if ($deposit->remittances->isEmpty()) {
            $pdf->Cell(186, 6, 'No remittance slips on this deposit.', 1, 1, 'C');
        }

        return round($total, 2);
    }

    /**
     * TOTAL plus the signature block. The declared amount is printed beside the
     * computed one: a mismatch is the whole reason a teller checks the slip.
     */
    private static function footer(FPDF $pdf, CashierDeposit $deposit, float $lineTotal): void
    {
        $pdf->SetFont(self::FONT, 'B', 10);
        $pdf->Cell(118, 8, 'TOTAL', 1, 0, 'R');
        $pdf->Cell(68, 8, number_format($lineTotal, 2), 1, 1, 'R');

        $declared = round((float) ($deposit->amount ?? 0), 2);
        if ($declared !== $lineTotal) {
            $pdf->SetFont(self::FONT, '', 9);
            $pdf->Cell(118, 6, 'Declared deposit amount', 0, 0, 'R');
            $pdf->Cell(68, 6, number_format($declared, 2), 0, 1, 'R');
        }

        $pdf->Ln(12);
        $pdf->SetFont(self::FONT, '', 9);
        $pdf->Cell(90, 5, '_______________________', 0, 0, 'C');
        $pdf->Cell(90, 5, '_______________________', 0, 1, 'C');
        $pdf->Cell(90, 4, 'Deposited by', 0, 0, 'C');
        $pdf->Cell(90, 4, 'Received by (Bank)', 0, 1, 'C');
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
