<?php

namespace App\Services;

use App\Models\DocStatus;
use App\Models\Item;
use App\Models\TransferOut;
use Illuminate\Support\Facades\DB;

class TransferOutPostService
{
    /** Location enum value -> the item stock column it tracks. */
    private const STOCK_COLUMN = [
        'STOCKROOM' => 'stock_stockroom',
        'SELLING AREA' => 'stock_selling_area',
        'BAD ORDER' => 'stock_bad_order',
    ];

    /** Resolve the header location to its stock column (defaults to stockroom). */
    private static function match(?string $location): string
    {
        return self::STOCK_COLUMN[$location] ?? 'stock_stockroom';
    }

    /**
     * Post a transfer out — decrements inventory for each line out of the
     * header's location (a stock-OUT move). Also stamps sent_at: a transfer out
     * leaves the branch on post.
     */
    public static function post(TransferOut $to, ?int $userId = null): TransferOut
    {
        if ($to->doc_status_name !== 'OPEN') {
            throw new \RuntimeException('Only OPEN transfer outs can be posted.');
        }

        $to->load('items');

        return DB::transaction(function () use ($to, $userId) {
            $location = $to->location ?? 'STOCKROOM';
            $field = self::match($to->location);
            $description = 'TRANSFER OUT ('.($to->branch_location ?? '').')';
            $docNo = (int) ($to->id);

            foreach ($to->items as $line) {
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
                    movementTypeCode: '210',
                    sign: '-',
                    qty: (float) ($line->qty ?? 0),
                    conversion: (float) ($line->conversion ?? 1),
                    uom: $line->uom,
                    docNo: $docNo,
                    docDate: $to->doc_date,
                    description: $description,
                    location1: $location,
                    itemCost: $line->unit_net_cost ?? $item->unit_cost_net,
                    itemPrice: $line->price,
                    userId: $userId,
                    sourceType: $to->getMorphClass(),
                    sourceId: $to->id,
                    sourceLineId: $line->id,
                ));

                // Stock-OUT against the document's actual location (was hardcoded
                // to stock_stockroom regardless of the header location, corrupting
                // SELLING AREA / BAD ORDER transfers).
                $item->{$field} = ($item->{$field} ?? 0) - $qtyImpact;
                $item->save();
            }

            $to->doc_status_id = DocStatus::idFor('POSTED');
            $to->posted_at = now();
            $to->sent_at = now();
            $to->updated_by = $userId;
            $to->save();

            return $to;
        });
    }
}
