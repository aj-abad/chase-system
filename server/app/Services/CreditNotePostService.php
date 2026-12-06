<?php

namespace App\Services;

use App\Models\CreditNote;
use App\Models\DocStatus;
use Illuminate\Support\Facades\DB;

/**
 * Credit-note lifecycle — recovered from legacy `credit.exe`.
 *
 * A credit note has NO GL / AR side-effect (the `f_post_pdc_ledger` insert belongs
 * to a different screen). "Posting" is purely a status flip:
 *
 *  - post()    finalize: is_draft 'YES'→'NO', printed_copy++, status → POSTED
 *              (legacy `w_reportsheet_cn_print.pb_print`; idempotent via the draft guard).
 *  - reprint() printed_copy++ only, no status change (legacy `w_reprint_credit_note`).
 *  - cancel()  is_cancelled (→ CANCELLED status) + total_amount = 0
 *              (legacy `w_main.cb_cancel`; idempotent via the not-cancelled guard).
 *
 * The credit-note number itself is assigned at draft-create time (see
 * {@see CreditNoteNumberService}), mirroring `f_gen_credit_code`; post() only
 * back-fills it if somehow missing.
 */
class CreditNotePostService
{
    /** Finalize a draft credit note (the legacy "print = post"). */
    public static function post(CreditNote $creditNote, ?int $userId = null): CreditNote
    {
        return DB::transaction(function () use ($creditNote, $userId) {
            $creditNote = CreditNote::lockForUpdate()->findOrFail($creditNote->id);

            if ($creditNote->doc_status_name === 'CANCELLED') {
                throw new \RuntimeException('Cancelled credit notes cannot be posted.');
            }
            if ($creditNote->doc_status_name === 'POSTED' || $creditNote->is_draft === 'NO') {
                throw new \RuntimeException('Credit note is already posted.');
            }

            // Header total = sum of line amounts; legacy rejects a non-positive total.
            $total = (float) $creditNote->items()->sum('amount');
            if ($total <= 0) {
                throw new \RuntimeException('Amount not specified.');
            }

            // Defensive: assign the per-site number if a draft reached post without one.
            if (empty($creditNote->legacy_doc_no) && $creditNote->site_code) {
                $creditNote->legacy_doc_no = CreditNoteNumberService::next($creditNote->site_code);
            }

            $from = $creditNote->doc_status_name;

            $creditNote->total_amount = $total;
            $creditNote->is_draft = 'NO';
            $creditNote->printed_copy = (int) ($creditNote->printed_copy ?? 0) + 1;
            $creditNote->doc_status_id = DocStatus::idFor('POSTED');
            $creditNote->updated_by = $userId;
            $creditNote->save();

            $creditNote->logAuditAction('posted', ['doc_status' => $from, 'is_draft' => 'YES'], ['doc_status' => 'POSTED', 'is_draft' => 'NO']);

            return $creditNote;
        });
    }

    /** Reprint: bump the printed-copy counter only (no status change). */
    public static function reprint(CreditNote $creditNote, ?int $userId = null): CreditNote
    {
        $creditNote->printed_copy = (int) ($creditNote->printed_copy ?? 0) + 1;
        if ($userId !== null) {
            $creditNote->updated_by = $userId;
        }
        $creditNote->save();

        $creditNote->logAuditAction('reprinted', [], ['printed_copy' => $creditNote->printed_copy]);

        return $creditNote;
    }

    /** Cancel: flag CANCELLED and zero the amount (legacy parity). Idempotent. */
    public static function cancel(CreditNote $creditNote, string $reason, ?int $userId = null): CreditNote
    {
        return DB::transaction(function () use ($creditNote, $reason, $userId) {
            $creditNote = CreditNote::lockForUpdate()->findOrFail($creditNote->id);

            if ($creditNote->doc_status_name === 'CANCELLED') {
                throw new \RuntimeException('Credit note is already cancelled.');
            }

            $from = $creditNote->doc_status_name;

            $creditNote->doc_status_id = DocStatus::idFor('CANCELLED');
            $creditNote->total_amount = 0;
            $creditNote->cancelled_reason = $reason;
            $creditNote->updated_by = $userId;
            $creditNote->save();

            $creditNote->logAuditAction('cancelled', ['doc_status' => $from], ['doc_status' => 'CANCELLED'], ['reason' => $reason]);

            return $creditNote;
        });
    }
}
