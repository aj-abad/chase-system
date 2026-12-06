<?php

namespace App\Services;

use App\Models\Cheque;
use App\Models\PayStatus;
use App\Models\SalesInvoice;
use Illuminate\Support\Facades\DB;

/**
 * A bounced cheque is money that never arrived. If this cheque's clear() had
 * applied an AR effect (ar_applied), bounce reverses it line-for-line — the
 * exact inverse of ChequeClearService. Cheques whose AR lives elsewhere
 * (migrated history, ar_applied=false) are flagged BOUNCED with no AR write.
 */
class ChequeBounceService
{
    /**
     * Move a cheque DEPOSITED/CLEARED -> BOUNCED, reversing AR if it was applied.
     */
    public static function bounce(Cheque $cheque, string $reason, ?string $bouncedDate = null, ?int $userId = null): Cheque
    {
        if (! in_array($cheque->status, ['ON_HAND', 'DEPOSITED', 'CLEARED'], true)) {
            throw new \RuntimeException("Cannot bounce a {$cheque->status} cheque.");
        }

        $fromStatus = $cheque->status;

        return DB::transaction(function () use ($cheque, $reason, $bouncedDate, $userId, $fromStatus) {
            if ($cheque->ar_applied) {
                $cheque->load('applications');

                foreach ($cheque->applications as $line) {
                    $si = self::resolveInvoice($line);
                    if (! $si) {
                        continue;
                    }

                    $si->pay_amount = max(0, ($si->pay_amount ?? 0) - (float) $line->amount);
                    $si->balance = ($si->si_amount ?? 0) - $si->pay_amount - ($si->return_amount ?? 0);
                    $si->pay_status_id = $si->balance <= 0
                        ? PayStatus::idFor('PAID')
                        : PayStatus::idFor('UNPAID');

                    $si->save();
                }
            }

            $cheque->update([
                'status' => 'BOUNCED',
                'ar_applied' => false,
                'bounced_date' => $bouncedDate ?? now()->toDateString(),
                'bounce_reason' => $reason,
                'updated_by' => $userId,
            ]);

            $cheque->logAuditAction(
                'bounced',
                ['status' => $fromStatus],
                ['status' => 'BOUNCED'],
                ['reason' => $reason],
            );

            return $cheque;
        });
    }

    private static function resolveInvoice($line): ?SalesInvoice
    {
        if ($line->sales_invoice_id) {
            return SalesInvoice::find($line->sales_invoice_id);
        }

        return SalesInvoice::where('id', $line->si_number)->first();
    }
}
