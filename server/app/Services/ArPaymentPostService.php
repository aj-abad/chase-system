<?php

namespace App\Services;

use App\Models\ArPayment;
use App\Models\PayStatus;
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
                    ? SalesInvoice::find($line->sales_invoice_id)
                    : SalesInvoice::where('id', (int) $line->si_number)->first();
                if (! $si) {
                    continue;
                }

                $si->pay_amount = ($si->pay_amount ?? 0) + $totalPaid;
                $si->balance = ($si->si_amount ?? 0) - $si->pay_amount - ($si->return_amount ?? 0);

                if ($si->balance <= 0) {
                    $si->pay_status_id = PayStatus::idFor('PAID');
                    $si->balance = 0;
                }

                $si->save();
            }

            // Update linked ARL total_collection
            if ($arp->arLedger) {
                $arp->arLedger->total_collection = ($arp->arLedger->total_collection ?? 0) + $arp->amount_paid;
                $arp->arLedger->save();
            }

            $arp->posted_by_id = $userId;
            $arp->posted_at = now();
            $arp->updated_by = $userId;
            $arp->save();

            return $arp;
        });
    }
}
