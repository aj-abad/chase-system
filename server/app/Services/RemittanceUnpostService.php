<?php

namespace App\Services;

use App\Models\DocStatus;
use App\Models\PaymentRemittance;
use Illuminate\Support\Facades\DB;

/**
 * Reverse a posted remittance slip back to OPEN — inverse of {@see RemittancePostService}
 * (post is a status-only flip; no SI/AR mutation to undo). New capability (legacy forbids
 * it). Blocked once the slip has been tagged into a cashier deposit; unpost that first.
 */
class RemittanceUnpostService
{
    public static function unpost(PaymentRemittance $rs, ?string $reason = null, ?int $userId = null): PaymentRemittance
    {
        if ($rs->doc_status_name !== 'POSTED') {
            throw new \RuntimeException('Only POSTED remittance slips can be unposted.');
        }
        if (\App\Models\DispatchClearing::where('rs_doc', $rs->id)->whereNull('cancelled_reason')->exists()
            || \App\Models\ArPayment::where('remittance_id', $rs->id)->whereNull('cancelled_reason')->exists()) {
            throw new \RuntimeException('Cancel or delete the linked dispatch clearing or AR payment first.');
        }
        if ($rs->deposit_tag || $rs->deposit_doc_no) {
            throw new \RuntimeException(
                "This remittance is tagged to cashier deposit #{$rs->deposit_doc_no}. Unpost that deposit first."
            );
        }

        return DB::transaction(function () use ($rs, $reason, $userId) {
            $rs->update([
                'doc_status_id' => DocStatus::idFor('OPEN'),
                'posted_by_id' => null,
                'posted_at' => null,
                'updated_by' => $userId,
            ]);

            $rs->logAuditAction(
                'unposted',
                ['status' => 'POSTED'],
                ['status' => 'OPEN'],
                $reason ? ['reason' => $reason] : [],
            );

            return $rs;
        });
    }
}
