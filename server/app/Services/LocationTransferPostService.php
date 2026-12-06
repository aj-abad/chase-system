<?php

namespace App\Services;

use App\Models\DocStatus;
use App\Models\Item;
use App\Models\LocationTransfer;
use Illuminate\Support\Facades\DB;

class LocationTransferPostService
{
    /** Location enum value -> the item stock column it tracks. */
    private const STOCK_COLUMN = [
        'STOCKROOM' => 'stock_stockroom',
        'SELLING AREA' => 'stock_selling_area',
        'BAD ORDER' => 'stock_bad_order',
    ];

    /**
     * Post a location transfer — moves stock out of each line's source location
     * and into its destination location. Total on-hand is unchanged.
     */
    public static function post(LocationTransfer $lt, ?int $userId = null): LocationTransfer
    {
        if ($lt->doc_status_name !== 'OPEN') {
            throw new \RuntimeException('Only OPEN location transfers can be posted.');
        }

        $lt->load('items');

        return DB::transaction(function () use ($lt, $userId) {
            // Location-only move — total on-hand is unchanged, so one ledger row
            // with affectsOnHand:false (begin == end) recording from -> to.
            $fromLoc = $lt->from_location ?? 'STOCKROOM';
            $toLoc = $lt->to_location ?? 'SELLING AREA';
            $fromCol = self::STOCK_COLUMN[$fromLoc] ?? 'stock_stockroom';
            $toCol = self::STOCK_COLUMN[$toLoc] ?? 'stock_selling_area';
            $description = "LOCATION TRANSFER ({$fromLoc} - {$toLoc})";
            $docNo = (int) ($lt->id);

            foreach ($lt->items as $line) {
                if (! $line->item_id) {
                    continue;
                }

                $item = Item::lockForUpdate()->find($line->item_id);
                if (! $item) {
                    continue;
                }

                $qtyImpact = (float) ($line->qty ?? 0) * (float) ($line->conversion ?? 1);

                // Item-ledger row — net-zero on total on-hand (location move only).
                ItemHistoryWriter::record($item, new MovementContext(
                    movementTypeCode: '211',
                    sign: '-',
                    qty: (float) ($line->qty ?? 0),
                    conversion: (float) ($line->conversion ?? 1),
                    affectsOnHand: false,
                    uom: $line->uom,
                    docNo: $docNo,
                    docDate: $lt->doc_date,
                    description: $description,
                    location1: $fromLoc,
                    location2: $toLoc,
                    itemCost: $line->unit_net_cost ?? $item->unit_cost_net,
                    itemPrice: $line->price,
                    userId: $userId,
                    sourceType: $lt->getMorphClass(),
                    sourceId: $lt->id,
                    sourceLineId: $line->id,
                ));

                // Move between the document's actual from/to locations (was
                // hardcoded stockroom -> selling area regardless of from/to,
                // corrupting BAD ORDER and reverse transfers).
                $item->{$fromCol} = ($item->{$fromCol} ?? 0) - $qtyImpact;
                $item->{$toCol} = ($item->{$toCol} ?? 0) + $qtyImpact;
                $item->save();
            }

            $lt->doc_status_id = DocStatus::idFor('POSTED');
            $lt->posted_at = now();
            $lt->updated_by = $userId;
            $lt->save();

            return $lt;
        });
    }
}
