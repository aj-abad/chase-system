<?php

namespace App\Services;

use App\Models\ArPayment;
use App\Models\PayStatus;
use App\Models\SalesInvoice;
use Illuminate\Support\Facades\DB;

/**
 * Reverse a posted AR payment — the exact inverse of {@see ArPaymentPostService}.
 * New capability (legacy forbids it). Blocked once the payment has been tagged into a
 * remittance slip; unwind that first (deposit → remittance → AR payment → AR ledger).
 */
class ArPaymentUnpostService
{
    public static function unpost(ArPayment $arp, ?string $reason = null, ?int $userId = null): ArPayment
    {
        if ($arp->status !== 'POSTED') {
            throw new \RuntimeException('Only POSTED AR payments can be unposted.');
        }
        self::assertNotConsumed($arp);

        return DB::transaction(function () use ($arp, $reason, $userId) {
            $arp = ArPayment::lockForUpdate()->findOrFail($arp->id);
            if ($arp->status !== 'POSTED') {
                throw new \RuntimeException('Only POSTED AR payments can be unposted.');
            }
            self::assertNotConsumed($arp);

            $arp->load('items', 'arLedger');

            // Reverse each line's payment on its invoice (inverse of post).
            foreach ($arp->items as $line) {
                $totalPaid = (float) ($line->cash_amount ?? 0)
                    + (float) ($line->check_amount ?? 0)
                    + (float) ($line->cm_amount ?? 0)
                    + (float) ($line->cn_amount ?? 0);

                if ($totalPaid <= 0) {
                    continue;
                }

                $si = $line->sales_invoice_id
                    ? SalesInvoice::whereKey($line->sales_invoice_id)->lockForUpdate()->first()
                    : SalesInvoice::where('id', (int) $line->si_number)->lockForUpdate()->first();
                if (! $si) {
                    continue;
                }

                $newPay = (float) ($si->pay_amount ?? 0) - $totalPaid;
                if ($newPay < -0.01) {
                    throw new \RuntimeException(
                        "Cannot unpost: invoice {$line->si_number} has further collections applied after this payment. Reverse those first."
                    );
                }

                $si->pay_amount = max(0, $newPay);
                $si->balance = (float) ($si->si_amount ?? 0) - $si->pay_amount - (float) ($si->return_amount ?? 0);
                $si->pay_status_id = $si->balance <= 0 ? PayStatus::idFor('PAID') : PayStatus::idFor('UNPAID');
                if ($si->balance < 0) {
                    $si->balance = 0;
                }
                $si->save();
            }

            // Back out the contribution this payment made to its AR ledger's collection total.
            if ($arp->arLedger) {
                $arp->arLedger->total_collection = max(
                    0,
                    (float) ($arp->arLedger->total_collection ?? 0) - (float) ($arp->amount_paid ?? 0)
                );
                $arp->arLedger->save();
            }

            $arp->posted_by_id = null;
            $arp->posted_at = null;
            // Unposting means the collection is being questioned, so it goes
            // back to the start of the gate: it must be verified again before
            // it can post. This also keeps the audit line below truthful.
            $arp->verified_at = null;
            $arp->verified_by_id = null;
            $arp->updated_by = $userId;
            $arp->save();

            $arp->logAuditAction(
                'unposted',
                ['status' => 'POSTED'],
                ['status' => 'OPEN'],
                $reason ? ['reason' => $reason] : [],
            );

            return $arp;
        });
    }

    private static function assertNotConsumed(ArPayment $arp): void
    {
        if ($arp->remittance_id) {
            throw new \RuntimeException(
                'This AR payment is tagged to a remittance slip. Unpost that remittance first.'
            );
        }
    }
}
