<?php

namespace App\Services;

use App\Models\ArLedgerItem;
use App\Models\CreditMemo;
use App\Models\PayStatus;
use App\Models\SalesInvoice;

/**
 * Applies (and reverses) a customer credit memo's effect on accounts-receivable.
 *
 * A posted CM is a customer return: it reduces what the customer still owes on
 * the originating sales invoice. The balance formula used everywhere in the
 * system is balance = si_amount - pay_amount - return_amount, but nothing ever
 * populated return_amount, so posted returns never lowered the customer's AR
 * (Phase 0.6). This service is the missing writer.
 *
 * The reduction is applied at the two levels the system tracks AR:
 *   - sales_invoices: the invoice's own running balance — the upstream source an
 *     AR ledger copies from when it is built ({@see ArLedgerController::store}).
 *   - ar_ledger_items: collectible lines already gathered into a collector
 *     ledger — the level the aging report and collection screens read.
 * Both move so a return is reflected whether or not the invoice has yet been
 * gathered for collection.
 *
 * No-op when the CM has no si_number (not linked to an invoice) or the linked
 * invoice has nothing outstanding (e.g. a cash sale) — there is no receivable to
 * reduce in those cases; the customer is refunded in cash, not on account.
 */
class CreditMemoArService
{
    public static function applyReturn(CreditMemo $cm, ?int $userId = null): void
    {
        self::adjust($cm, 1.0, $userId);
    }

    public static function reverseReturn(CreditMemo $cm, ?int $userId = null): void
    {
        self::adjust($cm, -1.0, $userId);
    }

    /**
     * Shift return_amount by +/- the CM's net amount on the originating invoice
     * and any active AR-ledger line for it, then recompute balance + pay status.
     */
    private static function adjust(CreditMemo $cm, float $direction, ?int $userId): void
    {
        $siNumber = $cm->si_number;
        $net = (float) ($cm->cm_amount ?? 0);

        if (! $siNumber || $net == 0.0) {
            return;
        }

        $delta = $direction * $net;

        // 1. The originating invoice's own AR position.
        // credit_memos.si_number is the invoice's id (legacy SINO = TSI1.DOCNO),
        // not the printed number, which repeats and is blank on half the invoices.
        $si = SalesInvoice::where('id', $siNumber)->lockForUpdate()->first();
        if ($si) {
            self::reapply($si, $delta, $userId);
        }

        // 2. Any collectible line already gathered for this invoice into a
        //    non-cancelled ledger — the level the aging report reads.
        ArLedgerItem::where('si_number', $siNumber)
            ->whereHas('arLedger', fn ($q) => $q->whereNull('cancelled_reason'))
            ->lockForUpdate()
            ->get()
            ->each(fn ($line) => self::reapply($line, $delta, $userId));
    }

    /**
     * Apply the signed return delta to one AR-bearing row (a sales invoice or an
     * AR-ledger item) using the system-standard balance formula.
     */
    private static function reapply(SalesInvoice|ArLedgerItem $row, float $delta, ?int $userId): void
    {
        $row->return_amount = max(0.0, (float) ($row->return_amount ?? 0) + $delta);
        $row->balance = (float) ($row->si_amount ?? 0)
            - (float) ($row->pay_amount ?? 0)
            - (float) ($row->return_amount ?? 0);

        if ($row->balance <= 0) {
            $row->balance = 0;
            $row->pay_status_id = PayStatus::idFor('PAID');
        } else {
            $row->pay_status_id = PayStatus::idFor('UNPAID');
        }

        $row->updated_by = $userId;
        $row->save();
    }
}
