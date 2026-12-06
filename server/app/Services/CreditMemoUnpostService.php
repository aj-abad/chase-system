<?php

namespace App\Services;

use App\Models\CreditMemo;
use App\Models\DocStatus;
use App\Models\Item;
use App\Models\SalesInvoiceItem;
use Illuminate\Support\Facades\DB;

/**
 * Reverse a posted credit memo back to OPEN — the inverse of
 * {@see CreditMemoPostService}. Removes the stock the post re-added (GOOD to
 * stockroom, B.O./LOOSE to bad order) and deletes the item-ledger rows it
 * appended. Refuses once the credit has been claimed.
 */
class CreditMemoUnpostService
{
    public static function unpost(CreditMemo $cm, ?string $reason = null, ?int $userId = null): CreditMemo
    {
        if ($cm->doc_status_name !== 'POSTED') {
            throw new \RuntimeException('Only POSTED credit memos can be unposted.');
        }

        return DB::transaction(function () use ($cm, $reason, $userId) {
            // Lock + re-assert POSTED under the row lock so concurrent unposts
            // can't double-reverse the same memo's stock.
            $cm = CreditMemo::lockForUpdate()->findOrFail($cm->id);
            if ($cm->doc_status_name !== 'POSTED') {
                throw new \RuntimeException('Only POSTED credit memos can be unposted.');
            }
            if ($cm->pay_status_name === 'CLAIMED') {
                throw new \RuntimeException('Cannot unpost, this credit memo has already been claimed.');
            }

            $cm->load('items');

            foreach ($cm->items as $line) {
                if (! $line->item_id) {
                    continue;
                }

                $item = Item::lockForUpdate()->find($line->item_id);
                if (! $item) {
                    continue;
                }

                $qtyImpact = (float) ($line->qty ?? 0) * (float) ($line->conversion ?? 1);
                $returnType = strtoupper($line->return_type ?? $cm->doc_type ?? 'B.O.');

                // Post added the returned stock; unpost removes it again.
                if ($returnType === 'GOOD') {
                    $item->stock_stockroom = ($item->stock_stockroom ?? 0) - $qtyImpact;
                } else {
                    $item->stock_bad_order = ($item->stock_bad_order ?? 0) - $qtyImpact;
                }

                $item->save();

                // Release the returned qty back to the invoice line (legacy RETQTY)
                // so it becomes returnable again.
                if ($line->si_rec_no) {
                    $siLine = SalesInvoiceItem::lockForUpdate()->find($line->si_rec_no);
                    if ($siLine) {
                        $siLine->return_qty = max(0.0, (float) ($siLine->return_qty ?? 0) - (float) ($line->qty ?? 0));
                        $siLine->save();
                    }
                }
            }

            ItemHistoryWriter::reverse($cm->getMorphClass(), $cm->id);

            // Undo the AR reduction the post applied (Phase 0.6).
            CreditMemoArService::reverseReturn($cm, $userId);

            $cm->doc_status_id = DocStatus::idFor('OPEN');
            $cm->updated_by = $userId;
            $cm->save();

            $cm->logAuditAction(
                'unposted',
                ['doc_status' => 'POSTED'],
                ['doc_status' => 'OPEN'],
                $reason ? ['reason' => $reason] : [],
            );

            return $cm;
        });
    }
}
