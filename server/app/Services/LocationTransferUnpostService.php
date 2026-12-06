<?php

namespace App\Services;

use App\Models\DocStatus;
use App\Models\Item;
use App\Models\LocationTransfer;
use Illuminate\Support\Facades\DB;

/**
 * Reverse a posted location transfer — the inverse of
 * {@see LocationTransferPostService}. A location transfer is a location-only
 * move (stock leaves the `from` location and enters the `to` location; total
 * on-hand is unchanged), so unpost moves the stock back: it returns each line's
 * quantity to the `from` location and removes it from the `to` location, then
 * deletes the appended item-ledger rows.
 *
 * Location transfers are not claimable and have no downstream documents, so the
 * guard is status-only (POSTED/PRINTED) — there is no CLAIMED check.
 */
class LocationTransferUnpostService
{
    /** Location enum value -> the item stock column it tracks. */
    private const STOCK_COLUMN = [
        'STOCKROOM' => 'stock_stockroom',
        'SELLING AREA' => 'stock_selling_area',
        'BAD ORDER' => 'stock_bad_order',
    ];

    public static function unpost(LocationTransfer $lt, ?string $reason = null, ?int $userId = null): LocationTransfer
    {
        if (! in_array($lt->doc_status_name, ['POSTED', 'PRINTED'], true)) {
            throw new \RuntimeException('Only POSTED location transfers can be unposted.');
        }

        return DB::transaction(function () use ($lt, $reason, $userId) {
            $lt = LocationTransfer::lockForUpdate()->findOrFail($lt->id);
            if (! in_array($lt->doc_status_name, ['POSTED', 'PRINTED'], true)) {
                throw new \RuntimeException('Only POSTED location transfers can be unposted.');
            }

            $lt->load('items');

            // Post moved stock from -> to; unpost moves it back to -> from using
            // the same STOCK_COLUMN map (opposite signs).
            $fromLoc = $lt->from_location ?? 'STOCKROOM';
            $toLoc = $lt->to_location ?? 'SELLING AREA';
            $fromCol = self::STOCK_COLUMN[$fromLoc] ?? 'stock_stockroom';
            $toCol = self::STOCK_COLUMN[$toLoc] ?? 'stock_selling_area';

            foreach ($lt->items as $line) {
                if (! $line->item_id) {
                    continue;
                }

                $item = Item::lockForUpdate()->find($line->item_id);
                if (! $item) {
                    continue;
                }

                $qtyImpact = (float) ($line->qty ?? 0) * (float) ($line->conversion ?? 1);

                $item->{$fromCol} = ($item->{$fromCol} ?? 0) + $qtyImpact;
                $item->{$toCol} = ($item->{$toCol} ?? 0) - $qtyImpact;
                $item->save();
            }

            ItemHistoryWriter::reverse($lt->getMorphClass(), $lt->id);

            $lt->update([
                'doc_status_id' => DocStatus::idFor('OPEN'),
                'posted_at' => null,
                'posted_by_id' => null,
                'updated_by' => $userId,
            ]);

            $lt->logAuditAction(
                'unposted',
                ['doc_status' => 'POSTED'],
                ['doc_status' => 'OPEN'],
                $reason ? ['reason' => $reason] : [],
            );

            return $lt;
        });
    }
}
