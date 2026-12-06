<?php

namespace App\Services;

use App\Models\Voucher;

/**
 * Header payable roll-up — recovered from legacy `of_computeinvoice`:
 *
 *     amount       = net + adjustments − deductions − ewt
 *     check_amount = amount
 *
 * For a supplier voucher the totals come from the invoice grid; for an expense
 * voucher they come straight off the header (no invoice lines). This re-derives
 * deduction/adjustment totals from the API-managed line tables and, when invoice
 * lines exist, the invoice/ewt totals too; otherwise it trusts the header values
 * (expense-style, and a safety net until the invoices tab is wired in the UI).
 */
class VoucherComputeService
{
    public static function recompute(Voucher $voucher): Voucher
    {
        $voucher->loadMissing(['deductions', 'adjustments', 'vendorInvoices']);

        $deduction = round((float) $voucher->deductions->sum('amount'), 2);
        $adjustment = round((float) $voucher->adjustments->sum('amount'), 2);

        if ($voucher->vendorInvoices->isNotEmpty()) {
            $invoiceAmount = round((float) $voucher->vendorInvoices->sum('amount'), 2);
            $net = round((float) $voucher->vendorInvoices->sum('net_amount'), 2);
            $ewt = VoucherEwtService::recompute($voucher);
        } else {
            // Expense voucher (or invoice lines not yet managed via API): the
            // header carries the invoice/ewt figures directly.
            $invoiceAmount = round((float) ($voucher->invoice_amount ?? 0), 2);
            $net = $invoiceAmount;
            $ewt = round((float) ($voucher->ewt_amount ?? 0), 2);
        }

        $voucher->invoice_amount = $invoiceAmount;
        $voucher->ewt_amount = $ewt;
        $voucher->deduction_amount = $deduction;
        $voucher->adjustment_amount = $adjustment;
        $voucher->amount = round($net + $adjustment - $deduction - $ewt, 2);
        $voucher->check_amount = $voucher->amount;

        return $voucher;
    }
}
