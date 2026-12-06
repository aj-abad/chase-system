<?php

namespace App\Services;

use App\Models\Cheque;
use App\Models\PayStatus;
use App\Models\SalesInvoice;
use Illuminate\Support\Facades\DB;

/**
 * Clearing is the AR-reducing event for cheques entered in this module: when a
 * cheque clears the bank, the invoices it was applied to get paid down. The SI
 * math mirrors ArLedgerPostService so the two paths can never drift.
 *
 * Migrated history is NOT cleared through here — it arrives status=CLEARED with
 * the AR effect already on the SI (via the original ar_payment), ar_applied=false.
 */
class ChequeClearService
{
    /**
     * Move a cheque ON_HAND/DEPOSITED -> CLEARED and apply its AR effect.
     */
    public static function clear(Cheque $cheque, ?string $clearedDate = null, ?int $userId = null): Cheque
    {
        if (! in_array($cheque->status, ['ON_HAND', 'DEPOSITED'], true)) {
            throw new \RuntimeException("Only an on-hand or deposited cheque can be cleared (this one is {$cheque->status}).");
        }

        // Postdated cheques can only clear once matured.
        if ($cheque->cheque_type === 'POSTDATED' && ! $cheque->isMatured()) {
            throw new \RuntimeException('Postdated cheque has not matured yet — cannot clear before its maturity date.');
        }

        $fromStatus = $cheque->status;

        return DB::transaction(function () use ($cheque, $clearedDate, $userId, $fromStatus) {
            $cheque->load('applications');

            foreach ($cheque->applications as $line) {
                $si = self::resolveInvoice($line);
                if (! $si) {
                    continue;
                }

                $si->pay_amount = ($si->pay_amount ?? 0) + (float) $line->amount;
                $si->balance = ($si->si_amount ?? 0) - $si->pay_amount - ($si->return_amount ?? 0);

                if ($si->balance <= 0) {
                    $si->pay_status_id = PayStatus::idFor('PAID');
                    $si->balance = 0;
                }

                $si->save();
            }

            $cheque->update([
                'status' => 'CLEARED',
                'ar_applied' => true,
                'cleared_date' => $clearedDate ?? now()->toDateString(),
                'updated_by' => $userId,
            ]);

            $cheque->logAuditAction(
                'cleared',
                ['status' => $fromStatus],
                ['status' => 'CLEARED'],
                ['cleared_date' => $cheque->cleared_date?->toDateString()],
            );

            return $cheque;
        });
    }

    /**
     * Resolve an application line to its SI — prefer the FK, fall back to the
     * unique id the si_number snapshot actually holds (same rule as
     * ArLedgerPostService).
     */
    private static function resolveInvoice($line): ?SalesInvoice
    {
        if ($line->sales_invoice_id) {
            return SalesInvoice::find($line->sales_invoice_id);
        }

        return SalesInvoice::where('id', $line->si_number)->first();
    }
}
