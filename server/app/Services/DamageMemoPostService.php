<?php

namespace App\Services;

use App\Models\DamageMemo;
use App\Models\DocStatus;
use App\Models\Item;
use Illuminate\Support\Facades\DB;

class DamageMemoPostService
{
    public static function post(DamageMemo $dm, ?int $userId = null): DamageMemo
    {
        if ($dm->doc_status_name !== 'OPEN') {
            throw new \RuntimeException('Only OPEN damage memos can be posted.');
        }

        $dm->load(['items', 'supplier']);

        return DB::transaction(function () use ($dm, $userId) {
            // Return to supplier (stock leaves) — append item-ledger rows.
            $description = 'RETURN TO SUPPLIER ('.($dm->supplier?->code ?? '').' - '.($dm->supplier?->name ?? '').')';
            $docNo = (int) ($dm->id);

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
                $location = $returnType === 'GOOD' ? 'STOCKROOM' : 'BAD ORDER';

                // Item-ledger row — before the stock mutation (begin = pre-state).
                ItemHistoryWriter::record($item, new MovementContext(
                    movementTypeCode: '203',
                    sign: '-',
                    qty: (float) ($line->qty ?? 0),
                    conversion: (float) ($line->conversion ?? 1),
                    uom: $line->uom,
                    docNo: $docNo,
                    docDate: $dm->doc_date,
                    description: $description,
                    location1: $location,
                    itemCost: $line->unit_net_cost ?? $item->unit_cost_net,
                    itemPrice: $line->price,
                    userId: $userId,
                    sourceType: $dm->getMorphClass(),
                    sourceId: $dm->id,
                    sourceLineId: $line->id,
                ));

                if ($returnType === 'GOOD') {
                    $item->stock_stockroom = ($item->stock_stockroom ?? 0) - $qtyImpact;
                } else {
                    // B.O. and LOOSE both come from bad order stock
                    $item->stock_bad_order = ($item->stock_bad_order ?? 0) - $qtyImpact;
                }

                $item->save();
            }

            $dm->update([
                'doc_status_id' => DocStatus::idFor('POSTED'),
                'posted_by_id' => $userId,
                'posted_at' => now(),
                'updated_by' => $userId,
            ]);

            return $dm;
        });
    }
}
