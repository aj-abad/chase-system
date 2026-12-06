<?php

namespace App\Services;

use App\Models\DocStatus;
use App\Models\Item;
use App\Models\TransferIn;
use Illuminate\Support\Facades\DB;

/**
 * Post a transfer in — a stock-IN move that adds each line's quantity to the
 * header destination location's stock column. Mirrors
 * {@see TransferInUnpostService}, which is the exact inverse.
 */
class TransferInPostService
{
    /** Location enum value -> the item stock column it tracks. */
    private const STOCK_COLUMN = [
        'STOCKROOM' => 'stock_stockroom',
        'SELLING AREA' => 'stock_selling_area',
        'BAD ORDER' => 'stock_bad_order',
    ];

    public static function post(TransferIn $ti, ?int $userId = null): TransferIn
    {
        if ($ti->doc_status_name !== 'OPEN') {
            throw new \RuntimeException('Only OPEN transfer ins can be posted.');
        }

        $ti->load('items');

        return DB::transaction(function () use ($ti, $userId) {
            $description = 'TRANSFER IN ('.($ti->branch_location ?? '').')';
            $docNo = (int) ($ti->id);

            // Stock IN lands on the header destination location. The ledger row
            // records $ti->location, so the stock column must honor it too —
            // hardcoding stock_stockroom corrupted on-hand for SELLING AREA
            // transfers (the column written disagreed with the ledger location).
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

                // Item-ledger row — before the stock mutation (begin = pre-state).
                ItemHistoryWriter::record($item, new MovementContext(
                    movementTypeCode: '209',
                    sign: '+',
                    qty: (float) ($line->qty ?? 0),
                    conversion: (float) ($line->conversion ?? 1),
                    uom: $line->uom,
                    docNo: $docNo,
                    docDate: $ti->doc_date,
                    description: $description,
                    location1: $location,
                    itemCost: $line->unit_net_cost ?? $item->unit_cost_net,
                    itemPrice: $line->price,
                    userId: $userId,
                    sourceType: $ti->getMorphClass(),
                    sourceId: $ti->id,
                    sourceLineId: $line->id,
                ));

                $item->{$stockCol} = ($item->{$stockCol} ?? 0) + $qtyImpact;
                $item->save();
            }

            $ti->doc_status_id = DocStatus::idFor('POSTED');
            $ti->posted_at = now();
            $ti->updated_by = $userId;
            $ti->save();

            return $ti;
        });
    }
}
