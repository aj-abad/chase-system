<?php

namespace App\Services;

use App\Models\ArLedgerItem;
use App\Models\DocStatus;
use App\Models\Item;
use App\Models\SalesInvoice;
use Illuminate\Support\Facades\DB;

/**
 * Reverse a posted sales invoice back to an editable PENDING draft — the exact
 * inverse of {@see SalesInvoicePostService}. Re-adds the stock the post removed,
 * deletes the item-ledger rows it appended, drops the AR ledger item it created,
 * and clears the assigned invoice number so a re-post draws a clean one.
 *
 * Refuses to run once money has moved against the invoice (any collection on the
 * SI or its AR ledger item) — those reversals belong to the AR module, not here.
 */
class SalesInvoiceUnpostService
{
    public static function unpost(SalesInvoice $si, ?string $reason = null, ?int $userId = null): SalesInvoice
    {
        // Fast pre-check; the authoritative check happens under the row lock below.
        if ($si->doc_status_name !== 'POSTED') {
            throw new \RuntimeException('Only POSTED sales invoices can be unposted.');
        }

        return DB::transaction(function () use ($si, $reason, $userId) {
            // Lock the SI row and re-assert POSTED inside the transaction so two
            // concurrent unposts can't both reverse the same invoice (which would
            // double-restore stock — the SI state, not the item rows, is the
            // contended resource here).
            $si = SalesInvoice::lockForUpdate()->findOrFail($si->id);
            if ($si->doc_status_name !== 'POSTED') {
                throw new \RuntimeException('Only POSTED sales invoices can be unposted.');
            }

            $si->load(['items', 'customer']);

            // Collections guard — CREDIT sale: posted AR collections are written
            // back to SalesInvoice.pay_amount (see ArLedgerPostService /
            // ArPaymentPostService). CASH sale: pay_amount is the synthetic
            // "paid at counter" marker set by post(), not a real collection, so it
            // must not block reversal.
            if ($si->pay_type !== 'CASH' && (float) ($si->pay_amount ?? 0) > 0) {
                throw new \RuntimeException('Cannot unpost, this invoice already has collections recorded.');
            }

            // AR ledger items for this invoice. A draft (unposted-ledger) payment
            // sits on the AR item before it reaches the SI header, so guard on the
            // sum across EVERY matching row — si_number is a loose, non-unique key,
            // and an arbitrary first() could miss a paid sibling.
            $arItems = ArLedgerItem::where('si_number', $si->si_number)->get();
            if ((float) $arItems->sum('pay_amount') > 0) {
                throw new \RuntimeException('Cannot unpost, this invoice already has collections recorded in the AR ledger.');
            }
            // More than one uncollected AR entry shares this si_number — refuse
            // rather than guess which to drop. Resolve in the AR module first.
            if ($arItems->count() > 1) {
                throw new \RuntimeException('Cannot unpost, multiple AR ledger entries reference this invoice. Resolve them in the AR module first.');
            }

            NumberCounterService::advanceTo(SalesInvoice::NUMBER_COUNTER, (int) $si->si_number);

            // 1. Reverse inventory + delete the item-ledger rows this SI emitted.
            foreach ($si->items as $line) {
                if (! $line->item_id) {
                    continue;
                }

                $item = Item::lockForUpdate()->find($line->item_id);
                if (! $item) {
                    continue;
                }

                $trType = $line->transaction_type ?? 'S';
                $sign = in_array($trType, ['S', 'D'], true) ? '-' : ($trType === 'R' ? '+' : null);
                if ($sign === null) {
                    continue;
                }

                $qtyImpact = (float) ($line->qty ?? 0) * (float) ($line->conversion ?? 1);

                // Post applied: stock += (sign === '-' ? -qtyImpact : +qtyImpact).
                // Unpost applies the opposite delta to restore the prior on-hand.
                $item->stock_selling_area = ($item->stock_selling_area ?? 0)
                    + ($sign === '-' ? $qtyImpact : -$qtyImpact);
                // last_sold_at is intentionally left as-is: the pre-post value is
                // not recoverable and the column is informational, not a stock figure.
                $item->save();
            }

            ItemHistoryWriter::reverse($si->getMorphClass(), $si->id);

            // 2. Drop the single uncollected AR ledger item (none for a cash sale).
            $arItems->first()?->delete();

            // 3. Reset pay state and clear the old number from the draft.
            $si->pay_status_id = null;
            $si->pay_type = null;
            $si->pay_amount = 0;
            $si->balance = $si->si_amount;
            $si->due_date = null;
            $si->si_number = null;
            $si->si_date = null;

            // 4. Back to an editable draft.
            $si->doc_status_id = DocStatus::idFor('PENDING');
            $si->updated_by = $userId;
            $si->save();

            $si->logAuditAction(
                'unposted',
                ['doc_status' => 'POSTED'],
                ['doc_status' => 'PENDING'],
                $reason ? ['reason' => $reason] : [],
            );

            return $si;
        });
    }
}
