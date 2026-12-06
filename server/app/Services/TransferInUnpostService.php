<?php

namespace App\Services;

use App\Models\DocStatus;
use App\Models\Item;
use App\Models\TransferIn;
use Illuminate\Support\Facades\DB;

/**
 * Reverse a posted transfer in — the inverse of {@see TransferInPostService}.
 * Posting adds each line's quantity to the header destination location; unpost
 * removes it from that same (correct) location column, then deletes the appended
 * item-ledger rows and flips POSTED -> OPEN.
 *
 * Transfer ins are not claimable and have no downstream documents, so the guard
 * is status-only (POSTED/PRINTED) — there is no CLAIMED check.
 */
class TransferInUnpostService
{
    /** Location enum value -> the item stock column it tracks. */
    private const STOCK_COLUMN = [
        'STOCKROOM' => 'stock_stockroom',
        'SELLING AREA' => 'stock_selling_area',
        'BAD ORDER' => 'stock_bad_order',
    ];

    public static function unpost(TransferIn $ti, ?string $reason = null, ?int $userId = null): TransferIn
    {
        if (! in_array($ti->doc_status_name, ['POSTED', 'PRINTED'], true)) {
            throw new \RuntimeException('Only POSTED transfer ins can be unposted.');
        }

        return DB::transaction(function () use ($ti, $reason, $userId) {
            $ti = TransferIn::lockForUpdate()->findOrFail($ti->id);
            if (! in_array($ti->doc_status_name, ['POSTED', 'PRINTED'], true)) {
                throw new \RuntimeException('Only POSTED transfer ins can be unposted.');
            }

            $ti->load('items');

            // Post added stock to the header location; unpost removes it from the
            // same column (opposite sign).
            $location = $ti->location ?? 'STOCKROOM';
            $stockCol = self::STOCK_COLUMN[$location] ?? 'stock_stockroom';

            foreach ($ti->items as $line) {
                if (! $line->item_id) {
                    continue;
                }

                $item = Item::lockForUpdate()->find($line->item_id);
                if (! $item) {
                    continue;
                }

                $qtyImpact = (float) ($line->qty ?? 0) * (float) ($line->conversion ?? 1);

                $item->{$stockCol} = ($item->{$stockCol} ?? 0) - $qtyImpact;
                $item->save();
            }

            ItemHistoryWriter::reverse($ti->getMorphClass(), $ti->id);

            $ti->update([
                'doc_status_id' => DocStatus::idFor('OPEN'),
                'posted_at' => null,
                'posted_by_id' => null,
                'updated_by' => $userId,
            ]);

            $ti->logAuditAction(
                'unposted',
                ['doc_status' => 'POSTED'],
                ['doc_status' => 'OPEN'],
                $reason ? ['reason' => $reason] : [],
            );

            return $ti;
        });
    }
}
