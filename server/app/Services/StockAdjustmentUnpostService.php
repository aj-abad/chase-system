<?php

namespace App\Services;

use App\Models\DocStatus;
use App\Models\Item;
use App\Models\StockAdjustment;
use Illuminate\Support\Facades\DB;

/**
 * Reverse a posted stock adjustment — the inverse of
 * {@see StockAdjustmentPostService}. A stock adjustment applies a SIGNED delta
 * per line (the line's qty carries the direction) to that line's own location
 * column, so unpost subtracts the exact same per-line impact back out, then
 * deletes the appended item-ledger rows.
 *
 * Stock adjustments are not claimable and have no downstream documents, so the
 * guard is status-only (POSTED/PRINTED) — there is no CLAIMED check.
 */
class StockAdjustmentUnpostService
{
    public static function unpost(StockAdjustment $sa, ?string $reason = null, ?int $userId = null): StockAdjustment
    {
        if (! in_array($sa->doc_status_name, ['POSTED', 'PRINTED'], true)) {
            throw new \RuntimeException('Only POSTED stock adjustments can be unposted.');
        }

        return DB::transaction(function () use ($sa, $reason, $userId) {
            $sa = StockAdjustment::lockForUpdate()->findOrFail($sa->id);
            if (! in_array($sa->doc_status_name, ['POSTED', 'PRINTED'], true)) {
                throw new \RuntimeException('Only POSTED stock adjustments can be unposted.');
            }

            $sa->load('items');

            foreach ($sa->items as $line) {
                if (! $line->item_id) {
                    continue;
                }

                $item = Item::lockForUpdate()->find($line->item_id);
                if (! $item) {
                    continue;
                }

                // Resolve the same per-line stock column the post mutated, then
                // subtract the exact signed impact the post applied.
                $field = self::stockColumn($line->location);
                $qtyImpact = (float) ($line->qty ?? 0) * (float) ($line->conversion ?? 1);

                $item->{$field} = ($item->{$field} ?? 0) - $qtyImpact;
                $item->save();
            }

            ItemHistoryWriter::reverse($sa->getMorphClass(), $sa->id);

            $sa->update([
                'doc_status_id' => DocStatus::idFor('OPEN'),
                'posted_at' => null,
                'posted_by_id' => null,
                'updated_by' => $userId,
            ]);

            $sa->logAuditAction(
                'unposted',
                ['doc_status' => 'POSTED'],
                ['doc_status' => 'OPEN'],
                $reason ? ['reason' => $reason] : [],
            );

            return $sa;
        });
    }

    /**
     * Map a line's location enum to the item stock column it tracks. Mirrors
     * {@see StockAdjustmentPostService} exactly (same default) so unpost reverses
     * on the very column the post mutated.
     */
    private static function stockColumn(?string $location): string
    {
        return match (strtoupper(trim($location ?? ''))) {
            'STOCKROOM' => 'stock_stockroom',
            'SELLING AREA' => 'stock_selling_area',
            'BAD ORDER' => 'stock_bad_order',
            default => 'stock_selling_area',
        };
    }
}
