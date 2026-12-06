<?php

namespace App\Services;

use App\Models\CashierDeposit;
use App\Models\DocStatus;
use Illuminate\Support\Facades\DB;

/**
 * Reverse a posted cashier deposit back to OPEN — post is a status-only flip (the
 * remittance tagging happens at store(), and is undone at destroy()), so unpost just
 * returns the deposit to an editable OPEN state with its remittances still tagged.
 * Top of the AR collection chain — nothing consumes a deposit, so no downstream guard.
 */
class CashierDepositUnpostService
{
    public static function unpost(CashierDeposit $deposit, ?string $reason = null, ?int $userId = null): CashierDeposit
    {
        if ($deposit->doc_status_name !== 'POSTED') {
            throw new \RuntimeException('Only POSTED deposits can be unposted.');
        }

        return DB::transaction(function () use ($deposit, $reason, $userId) {
            $deposit->update([
                'doc_status_id' => DocStatus::idFor('OPEN'),
                'posted_by_id' => null,
                'posted_at' => null,
                'updated_by' => $userId,
            ]);

            $deposit->logAuditAction(
                'unposted',
                ['status' => 'POSTED'],
                ['status' => 'OPEN'],
                $reason ? ['reason' => $reason] : [],
            );

            return $deposit;
        });
    }
}
