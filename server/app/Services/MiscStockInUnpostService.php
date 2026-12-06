<?php

namespace App\Services;

use App\Models\DocStatus;
use App\Models\Item;
use App\Models\MiscStockIn;
use Illuminate\Support\Facades\DB;

/**
 * Reverse a posted misc stock in — the inverse of {@see MiscStockInPostService}.
 * A misc stock in adds each line's quantity to the document's single header
 * location (movement type 220, sign +), so unpost removes that same quantity
 * from that same header-location column, then deletes the appended item-ledger
 * rows.
 *
 * Misc stock ins are not claimable and have no downstream documents, so the
 * guard is status-only (POSTED/PRINTED) — there is no CLAIMED check.
 */
class MiscStockInUnpostService
{
    public static function unpost(MiscStockIn $msi, ?string $reason = null, ?int $userId = null): MiscStockIn
    {
        if (! in_array($msi->doc_status_name, ['POSTED', 'PRINTED'], true)) {
            throw new \RuntimeException('Only POSTED misc stock in documents can be unposted.');
        }

        return DB::transaction(function () use ($msi, $reason, $userId) {
            $msi = MiscStockIn::lockForUpdate()->findOrFail($msi->id);
            if (! in_array($msi->doc_status_name, ['POSTED', 'PRINTED'], true)) {
                throw new \RuntimeException('Only POSTED misc stock in documents can be unposted.');
            }

            $msi->load('items');

            // Post added stock to the header location; unpost removes it from the
            // same column resolved the same way the post service does.
            $field = match ($msi->location) {
                'STOCKROOM' => 'stock_stockroom',
                'SELLING AREA' => 'stock_selling_area',
                default => 'stock_selling_area',
            };

            foreach ($msi->items as $line) {
                if (! $line->item_id) {
                    continue;
                }

                $item = Item::lockForUpdate()->find($line->item_id);
                if (! $item) {
                    continue;
                }

                $qtyImpact = (float) ($line->qty ?? 0) * (float) ($line->conversion ?? 1);

                $item->{$field} = ($item->{$field} ?? 0) - $qtyImpact;
                $item->save();
            }

            ItemHistoryWriter::reverse($msi->getMorphClass(), $msi->id);

            $msi->update([
                'doc_status_id' => DocStatus::idFor('OPEN'),
                'posted_at' => null,
                'posted_by_id' => null,
                'updated_by' => $userId,
            ]);

            $msi->logAuditAction(
                'unposted',
                ['doc_status' => 'POSTED'],
                ['doc_status' => 'OPEN'],
                $reason ? ['reason' => $reason] : [],
            );

            return $msi;
        });
    }
}
