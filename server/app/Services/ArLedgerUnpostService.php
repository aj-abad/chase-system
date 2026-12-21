<?php

namespace App\Services;

use App\Models\ArLedger;
use App\Models\PayStatus;
use App\Models\SalesInvoice;
use Illuminate\Support\Facades\DB;

/**
 * Reverse a posted AR collection list — the exact inverse of {@see ArLedgerPostService}.
 *
 * The legacy app forbids this outright; it is a new capability. To preserve the
 * integrity the legacy prohibition protected, unpost is blocked once the ledger has
 * been carried downstream (into an AR Payment or a remittance slip): the chain must
 * be unwound in reverse (cashier deposit → remittance → AR payment → AR ledger).
 */
class ArLedgerUnpostService
{
    public static function unpost(ArLedger $arl, ?string $reason = null, ?int $userId = null): ArLedger
    {
        // Fast pre-checks; re-asserted under the row lock below.
        if ($arl->status !== 'POSTED') {
            throw new \RuntimeException('Only POSTED AR ledgers can be unposted.');
        }
        self::assertNotConsumed($arl);

        return DB::transaction(function () use ($arl, $reason, $userId) {
            // Lock + re-assert so two concurrent unposts can't both reverse the same
            // ledger (which would double-subtract each payment from its SI).
            $arl = ArLedger::lockForUpdate()->findOrFail($arl->id);
            if ($arl->status !== 'POSTED') {
                throw new \RuntimeException('Only POSTED AR ledgers can be unposted.');
            }
            self::assertNotConsumed($arl);

            $arl->load('items');

            // Reverse each applied payment on its SI (inverse of post: pay_amount -=,
            // balance recomputed from the canonical formula, pay_status recomputed).
            foreach ($arl->invoice_effects_applied ? $arl->items : [] as $line) {
                if (($line->pay_amount ?? 0) <= 0) {
                    continue;
                }

                // Reverse the exact invoice the post targeted: prefer the resolved FK,
                // else the unique id that this table's `si_number` holds.
                $si = $line->sales_invoice_id
                    ? SalesInvoice::whereKey($line->sales_invoice_id)->lockForUpdate()->first()
                    : SalesInvoice::where('id', $line->si_number)->lockForUpdate()->first();
                if (! $si) {
                    continue;
                }

                $newPay = (float) ($si->pay_amount ?? 0) - (float) $line->pay_amount;
                if ($newPay < -0.01) {
                    // Another collection was applied to this SI after this ledger;
                    // reversing now would corrupt it. Unwind the later one first.
                    throw new \RuntimeException(
                        "Cannot unpost: invoice {$line->si_number} has further collections applied after this ledger. Reverse those first."
                    );
                }

                $si->pay_amount = max(0, $newPay);
                $si->balance = (float) ($si->si_amount ?? 0) - $si->pay_amount - (float) ($si->return_amount ?? 0);
                $si->pay_status_id = $si->balance <= 0 ? PayStatus::idFor('PAID') : PayStatus::idFor('UNPAID');
                if ($si->balance < 0) {
                    $si->balance = 0; // mirror the post-time clamp
                }
                $si->save();
            }

            // Reset header back to an OPEN draft (status is derived from posted_by_id).
            $arl->total_collection = $arl->items->sum('pay_amount');
            if ($arl->rs_no) {
                $arl->rs_tag = false;
            }
            $arl->posted_by_id = null;
            $arl->posted_at = null;
            $arl->updated_by = $userId;
            $arl->save();

            $arl->logAuditAction(
                'unposted',
                ['status' => 'POSTED'],
                ['status' => 'OPEN'],
                $reason ? ['reason' => $reason] : [],
            );

            return $arl;
        });
    }

    private static function assertNotConsumed(ArLedger $arl): void
    {
        if ($arl->arp_no) {
            throw new \RuntimeException(
                "This AR ledger was carried into AR Payment #{$arl->arp_no}. Unpost that AR Payment first."
            );
        }
        if ($arl->rs_no) {
            throw new \RuntimeException(
                "This AR ledger is tagged to remittance slip #{$arl->rs_no}. Unpost that remittance first."
            );
        }
    }
}
