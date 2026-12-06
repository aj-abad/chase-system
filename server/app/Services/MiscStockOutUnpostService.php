<?php

namespace App\Services;

use App\Models\DocStatus;
use App\Models\Item;
use App\Models\MiscStockOut;
use Illuminate\Support\Facades\DB;

/**
 * Reverse a posted misc stock out — the inverse of
 * {@see MiscStockOutPostService}. The post subtracts each line's quantity from
 * the document's single header location, so unpost adds it back to that same
 * location and deletes the appended item-ledger rows.
 *
 * Misc stock outs are not claimable and have no downstream documents, so the
 * guard is status-only (POSTED/PRINTED) — there is no CLAIMED check.
 */
class MiscStockOutUnpostService
{
    /** Location enum value -> the item stock column it tracks. */
    private const STOCK_COLUMN = [
        'STOCKROOM' => 'stock_stockroom',
        'SELLING AREA' => 'stock_selling_area',
    ];

    public static function unpost(MiscStockOut $mso, ?string $reason = null, ?int $userId = null): MiscStockOut
    {
        if (! in_array($mso->doc_status_name, ['POSTED', 'PRINTED'], true)) {
            throw new \RuntimeException('Only POSTED misc stock out documents can be unposted.');
        }

        return DB::transaction(function () use ($mso, $reason, $userId) {
            $mso = MiscStockOut::lockForUpdate()->findOrFail($mso->id);
            if (! in_array($mso->doc_status_name, ['POSTED', 'PRINTED'], true)) {
                throw new \RuntimeException('Only POSTED misc stock out documents can be unposted.');
            }

            $mso->load('items');

            // Post subtracted from the header location; unpost adds back to that
            // same location using the same STOCK_COLUMN map (opposite sign).
            $loc = $mso->location ?? 'SELLING AREA';
            $col = self::STOCK_COLUMN[$loc] ?? 'stock_selling_area';

            foreach ($mso->items as $line) {
                if (! $line->item_id) {
                    continue;
                }

                $item = Item::lockForUpdate()->find($line->item_id);
                if (! $item) {
                    continue;
                }

                $qtyImpact = (float) ($line->qty ?? 0) * (float) ($line->conversion ?? 1);

                $item->{$col} = ($item->{$col} ?? 0) + $qtyImpact;
                $item->save();
            }

            ItemHistoryWriter::reverse($mso->getMorphClass(), $mso->id);

            $mso->update([
                'doc_status_id' => DocStatus::idFor('OPEN'),
                'posted_at' => null,
                'posted_by_id' => null,
                'updated_by' => $userId,
            ]);

            $mso->logAuditAction(
                'unposted',
                ['doc_status' => 'POSTED'],
                ['doc_status' => 'OPEN'],
                $reason ? ['reason' => $reason] : [],
            );

            return $mso;
        });
    }
}
