<?php

namespace App\Services;

use App\Models\DocStatus;
use App\Models\Item;
use App\Models\TransferOut;
use Illuminate\Support\Facades\DB;

/**
 * Reverse a posted transfer out — the inverse of {@see TransferOutPostService}.
 * Post is a stock-OUT against the header location; unpost ADDS each line's
 * quantity back to that same location column, deletes the appended item-ledger
 * rows, and returns the document to OPEN (also clearing sent_at — the goods
 * never left the branch).
 *
 * Transfer outs are not claimable, so the guard is status-only (POSTED/PRINTED)
 * — there is no CLAIMED check.
 */
class TransferOutUnpostService
{
    /** Location enum value -> the item stock column it tracks. */
    private const STOCK_COLUMN = [
        'STOCKROOM' => 'stock_stockroom',
        'SELLING AREA' => 'stock_selling_area',
        'BAD ORDER' => 'stock_bad_order',
    ];

    /** Resolve the header location to its stock column (defaults to stockroom). */
    private static function match(?string $location): string
    {
        return self::STOCK_COLUMN[$location] ?? 'stock_stockroom';
    }

    public static function unpost(TransferOut $to, ?string $reason = null, ?int $userId = null): TransferOut
    {
        if (! in_array($to->doc_status_name, ['POSTED', 'PRINTED'], true)) {
            throw new \RuntimeException('Only POSTED transfer outs can be unposted.');
        }

        return DB::transaction(function () use ($to, $reason, $userId) {
            $to = TransferOut::lockForUpdate()->findOrFail($to->id);
            if (! in_array($to->doc_status_name, ['POSTED', 'PRINTED'], true)) {
                throw new \RuntimeException('Only POSTED transfer outs can be unposted.');
            }

            $to->load('items');

            // Post subtracted from the header location; unpost adds it back to the
            // same column resolved via the same STOCK_COLUMN map.
            $field = self::match($to->location);

            foreach ($to->items as $line) {
                if (! $line->item_id) {
                    continue;
                }

                $item = Item::lockForUpdate()->find($line->item_id);
                if (! $item) {
                    continue;
                }

                $qtyImpact = (float) ($line->qty ?? 0) * (float) ($line->conversion ?? 1);

                $item->{$field} = ($item->{$field} ?? 0) + $qtyImpact;
                $item->save();
            }

            ItemHistoryWriter::reverse($to->getMorphClass(), $to->id);

            $to->update([
                'doc_status_id' => DocStatus::idFor('OPEN'),
                'posted_at' => null,
                'posted_by_id' => null,
                'sent_at' => null,
                'updated_by' => $userId,
            ]);

            $to->logAuditAction(
                'unposted',
                ['doc_status' => 'POSTED'],
                ['doc_status' => 'OPEN'],
                $reason ? ['reason' => $reason] : [],
            );

            return $to;
        });
    }
}
