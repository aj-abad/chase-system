<?php

namespace App\Services;

use App\Models\ArPayment;
use App\Models\ArLedger;
use App\Models\PayStatus;
use App\Models\PaymentRemittance;
use App\Models\SalesInvoice;
use Illuminate\Support\Facades\DB;

class ArPaymentPostService
{
    /**
     * Post an AR payment — finalizes SI payment statuses and updates ARL.
     */
    public static function post(ArPayment $arp, ?int $userId = null): ArPayment
    {
        if ($arp->status === 'OPEN') {
            throw new \RuntimeException('Verify this payment before posting it.');
        }

        if ($arp->status !== 'VERIFIED') {
            throw new \RuntimeException('Only a verified, unposted AR payment can be posted.');
        }

        $arp->load('items', 'arLedger');

        return DB::transaction(function () use ($arp, $userId) {
            $arp = ArPayment::lockForUpdate()->findOrFail($arp->id);
            if ($arp->status !== 'VERIFIED') {
                throw new \RuntimeException('Only a verified, unposted AR payment can be posted.');
            }
            $rs = PaymentRemittance::whereKey($arp->remittance_id)->lockForUpdate()->first();
            if (! $rs || $rs->doc_status_name !== 'POSTED' || $rs->rs_type !== 'COLLECTION' || (int) $rs->arl_no !== (int) $arp->ar_ledger_id) {
                throw new \RuntimeException('A posted collection remittance linked to this AR List is required.');
            }
            $arp->load('items');
            $ledger = ArLedger::whereKey($arp->ar_ledger_id)->lockForUpdate()->first();
            if (! $ledger || $ledger->status !== 'POSTED') {
                throw new \RuntimeException('The AR List must be posted.');
            }
            if ($ledger->invoice_effects_applied) {
                throw new \RuntimeException('This AR List was posted under the previous accounting workflow and requires reconciliation before posting payment.');
            }
            if (round((float) $arp->pay_cash, 2) !== round((float) $rs->cash, 2)
                || round((float) $arp->pay_check, 2) !== round((float) $rs->cheque, 2)) {
                throw new \RuntimeException('Payment cash and cheques must match the remittance.');
            }
            if (ArPayment::where('ar_ledger_id', $ledger->id)->whereKeyNot($arp->id)
                ->whereNull('cancelled_reason')->posted()->exists()) {
                throw new \RuntimeException('This AR List already has a posted payment.');
            }
            $ledgerLines = $ledger->items()->get()->keyBy('si_number');
            if ($arp->items->count() !== $ledgerLines->count() || $arp->items->pluck('si_number')->unique()->count() !== $arp->items->count()) {
                throw new \RuntimeException('Payment lines must match the AR List.');
            }
            foreach ($arp->items as $line) {
                $source = $ledgerLines->get($line->si_number);
                if (! $source || $source->customer_code !== $line->customer_code) {
                    throw new \RuntimeException('Payment lines must match the AR List.');
                }
                foreach (['CASH' => 'cash_amount', 'CHECK' => 'check_amount', 'CM' => 'cm_amount', 'CN' => 'cn_amount'] as $method => $field) {
                    $expected = $source->payment_method === $method ? (float) $source->pay_amount : 0.0;
                    if (round((float) $line->$field, 2) !== round($expected, 2)) {
                        throw new \RuntimeException('Payment amounts must match the AR List.');
                    }
                }
            }
            // Finalize SI payment statuses
            foreach ($arp->items as $line) {
                $totalPaid = ($line->cash_amount ?? 0)
                    + ($line->check_amount ?? 0)
                    + ($line->cm_amount ?? 0)
                    + ($line->cn_amount ?? 0);

                if ($totalPaid <= 0) {
                    continue;
                }

                // Prefer the resolved FK; fall back to the unique id that this
                // table's `si_number` column holds (DOCNO, not printed SINO).
                $si = $line->sales_invoice_id
                    ? SalesInvoice::whereKey($line->sales_invoice_id)->lockForUpdate()->first()
                    : SalesInvoice::where('id', (int) $line->si_number)->lockForUpdate()->first();
                if (! $si || $totalPaid > (float) $si->balance + 0.01) {
                    throw new \RuntimeException("Invoice {$line->si_number} is missing or its balance is insufficient.");
                }

                $si->pay_amount = ($si->pay_amount ?? 0) + $totalPaid;
                $si->balance = ($si->si_amount ?? 0) - $si->pay_amount - ($si->return_amount ?? 0);

                if ($si->balance <= 0) {
                    $si->pay_status_id = PayStatus::idFor('PAID');
                    $si->balance = 0;
                }

                $si->save();
            }

            $arp->posted_by_id = $userId;
            $arp->posted_at = now();
            $arp->updated_by = $userId;
            $arp->save();

            return $arp;
        });
    }
}
