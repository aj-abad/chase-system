<?php

namespace App\Services;

use App\Models\ArLedger;
use App\Models\PayStatus;
use App\Models\SalesInvoice;
use Illuminate\Support\Facades\DB;

class ArLedgerPostService
{
    /**
     * Post an AR ledger — updates linked SIs with payment info.
     */
    public static function post(ArLedger $arl, ?int $userId = null): ArLedger
    {
        if ($arl->status !== 'OPEN') {
            throw new \RuntimeException('Only OPEN AR ledgers can be posted.');
        }

        $arl->load('items');

        $hasPayment = $arl->items->contains(fn ($line) => ($line->pay_amount ?? 0) > 0);
        if (! $hasPayment) {
            throw new \RuntimeException('At least one line must have a payment recorded before posting.');
        }

        return DB::transaction(function () use ($arl, $userId) {
            // Update each SI's payment status from ledger lines
            foreach ($arl->items as $line) {
                if (($line->pay_amount ?? 0) <= 0) {
                    continue;
                }

                // Prefer the resolved FK; fall back to the unique id, which is
                // what this table's `si_number` column actually holds (DOCNO, not printed SINO).
                $si = $line->sales_invoice_id
                    ? SalesInvoice::find($line->sales_invoice_id)
                    : SalesInvoice::where('id', $line->si_number)->first();
                if (! $si) {
                    continue;
                }

                $si->pay_amount = ($si->pay_amount ?? 0) + $line->pay_amount;
                $si->balance = ($si->si_amount ?? 0) - $si->pay_amount - ($si->return_amount ?? 0);

                if ($si->balance <= 0) {
                    $si->pay_status_id = PayStatus::idFor('PAID');
                    // Note: previously assigned $si->pay_type = $line->pay_type
                    // here, but $si->pay_type is the SI's CASH/CREDIT category
                    // (set at creation by OrderSlipController based on terms),
                    // while $line->payment_method is the AR collection payment
                    // method (CASH/CHECK/CM/CN — different domain). The cross-
                    // assignment was a latent bug; removing it during the
                    // pay_type_kind enum rollout (Phase 1.5).
                    $si->balance = 0;
                }

                $si->save();
            }

            // Recalculate header totals
            $arl->total_collection = $arl->items->sum('pay_amount');

            // Tag remittance slip if linked
            if ($arl->rs_no) {
                $arl->rs_tag = true;
            }

            $arl->posted_by_id = $userId;
            $arl->posted_at = now();
            $arl->updated_by = $userId;
            $arl->save();

            return $arl;
        });
    }
}
