<?php

namespace App\Services;

use App\Models\DamageMemo;
use App\Models\DocStatus;
use App\Models\Item;
use Illuminate\Support\Facades\DB;

/**
 * Reverse a posted damage memo (return-to-supplier) — the inverse of
 * {@see DamageMemoPostService}. Adds back the stock the post removed (GOOD to
 * stockroom, B.O./LOOSE to bad order) and deletes the appended item-ledger rows.
 * Refuses once the memo has been claimed.
 */
class DamageMemoUnpostService
{
    public static function unpost(DamageMemo $dm, ?string $reason = null, ?int $userId = null): DamageMemo
    {
        if (! in_array($dm->doc_status_name, ['POSTED', 'PRINTED'], true)) {
            throw new \RuntimeException('Only POSTED damage memos can be unposted.');
        }

        return DB::transaction(function () use ($dm, $reason, $userId) {
            $dm = DamageMemo::lockForUpdate()->findOrFail($dm->id);
            if (! in_array($dm->doc_status_name, ['POSTED', 'PRINTED'], true)) {
                throw new \RuntimeException('Only POSTED damage memos can be unposted.');
            }
            if ($dm->pay_status_name === 'CLAIMED') {
                throw new \RuntimeException('Cannot unpost, this damage memo has already been claimed.');
            }

            $dm->load('items');

            // Post removed the returned stock; unpost adds it back to the same location.
            foreach ($dm->items as $line) {
                if (! $line->item_id) {
                    continue;
                }

                $item = Item::lockForUpdate()->find($line->item_id);
                if (! $item) {
                    continue;
                }

                $qtyImpact = (float) ($line->qty ?? 0) * (float) ($line->conversion ?? 1);
                $returnType = strtoupper($line->return_type ?? 'B.O.');

                if ($returnType === 'GOOD') {
                    $item->stock_stockroom = ($item->stock_stockroom ?? 0) + $qtyImpact;
                } else {
                    $item->stock_bad_order = ($item->stock_bad_order ?? 0) + $qtyImpact;
                }

                $item->save();
            }

            ItemHistoryWriter::reverse($dm->getMorphClass(), $dm->id);

            $dm->update([
                'doc_status_id' => DocStatus::idFor('OPEN'),
                'updated_by' => $userId,
            ]);

            $dm->logAuditAction(
                'unposted',
                ['doc_status' => 'POSTED'],
                ['doc_status' => 'OPEN'],
                $reason ? ['reason' => $reason] : [],
            );

            return $dm;
        });
    }
}
