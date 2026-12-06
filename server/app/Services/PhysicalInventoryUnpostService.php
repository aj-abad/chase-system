<?php

namespace App\Services;

use App\Models\DocStatus;
use App\Models\Item;
use App\Models\PhysicalInventory;
use Illuminate\Support\Facades\DB;

/**
 * Reverse a posted physical inventory — the inverse of
 * {@see PhysicalInventoryPostService}.
 *
 * A physical inventory count is NOT a delta movement: the post OVERWRITES the
 * item's header-location stock column to the line's counted value (`final_count`),
 * and snapshots the pre-count on-hand as each line's `system_qty`. Because the
 * post discarded the previous value, the only faithful inverse is to restore the
 * stock column to the captured `system_qty` snapshot — i.e. put the on-hand back
 * to exactly what it was the moment the count was posted. (A signed-variance
 * "add it back" would be wrong: stock was set absolutely, not adjusted.)
 *
 * Physical inventories are not claimable and have no downstream documents, so the
 * guard is status-only (POSTED/PRINTED) — there is no CLAIMED check.
 */
class PhysicalInventoryUnpostService
{
    /** Header location enum value -> the item stock column it tracks. */
    private const STOCK_COLUMN = [
        'STOCKROOM' => 'stock_stockroom',
        'SELLING AREA' => 'stock_selling_area',
        'BAD ORDER' => 'stock_bad_order',
    ];

    public static function unpost(PhysicalInventory $pi, ?string $reason = null, ?int $userId = null): PhysicalInventory
    {
        if (! in_array($pi->doc_status_name, ['POSTED', 'PRINTED'], true)) {
            throw new \RuntimeException('Only POSTED physical inventories can be unposted.');
        }

        return DB::transaction(function () use ($pi, $reason, $userId) {
            $pi = PhysicalInventory::lockForUpdate()->findOrFail($pi->id);
            if (! in_array($pi->doc_status_name, ['POSTED', 'PRINTED'], true)) {
                throw new \RuntimeException('Only POSTED physical inventories can be unposted.');
            }

            $pi->load('items');

            $location = strtoupper(trim($pi->location ?? ''));
            $field = self::STOCK_COLUMN[$location] ?? 'stock_selling_area';

            foreach ($pi->items as $line) {
                if (! $line->item_id) {
                    continue;
                }

                $item = Item::lockForUpdate()->find($line->item_id);
                if (! $item) {
                    continue;
                }

                // Post overwrote the stock column to final_count; restore it to
                // the pre-count on-hand captured at post time (system_qty).
                $item->{$field} = (float) ($line->system_qty ?? 0);
                $item->save();
            }

            ItemHistoryWriter::reverse($pi->getMorphClass(), $pi->id);

            $pi->update([
                'doc_status_id' => DocStatus::idFor('OPEN'),
                'posted_at' => null,
                'posted_by_id' => null,
                'updated_by' => $userId,
            ]);

            $pi->logAuditAction(
                'unposted',
                ['doc_status' => 'POSTED'],
                ['doc_status' => 'OPEN'],
                $reason ? ['reason' => $reason] : [],
            );

            return $pi;
        });
    }
}
