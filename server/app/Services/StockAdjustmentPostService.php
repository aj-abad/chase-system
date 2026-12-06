<?php

namespace App\Services;

use App\Models\DocStatus;
use App\Models\Item;
use App\Models\StockAdjustment;
use Illuminate\Support\Facades\DB;

class StockAdjustmentPostService
{
    /**
     * Post a stock adjustment — adjusts inventory for each line based on location.
     */
    public static function post(StockAdjustment $sa, ?int $userId = null): StockAdjustment
    {
        if ($sa->doc_status_name !== 'OPEN') {
            throw new \RuntimeException('Only OPEN stock adjustments can be posted.');
        }

        $sa->load('items');

        if ($sa->items->isEmpty()) {
            throw new \RuntimeException('Stock adjustment must have at least one item.');
        }

        return DB::transaction(function () use ($sa, $userId) {
            $docNo = (int) ($sa->id);

            foreach ($sa->items as $line) {
                if (! $line->item_id) {
                    continue;
                }

                $item = Item::lockForUpdate()->find($line->item_id);
                if (! $item) {
                    continue;
                }

                $location = strtoupper(trim($line->location ?? ''));

                $field = match ($location) {
                    'STOCKROOM' => 'stock_stockroom',
                    'SELLING AREA' => 'stock_selling_area',
                    'BAD ORDER' => 'stock_bad_order',
                    default => 'stock_selling_area',
                };

                $qtyImpact = (float) ($line->qty ?? 0) * (float) ($line->conversion ?? 1);

                // Item-ledger row — before the stock mutation (begin = pre-state).
                // Adjustments can be signed; direction comes from qtyImpact.
                ItemHistoryWriter::record($item, new MovementContext(
                    movementTypeCode: '212',
                    sign: $qtyImpact < 0 ? '-' : '+',
                    qty: abs((float) ($line->qty ?? 0)),
                    conversion: (float) ($line->conversion ?? 1),
                    uom: $line->uom,
                    docNo: $docNo,
                    docDate: $sa->doc_date,
                    description: 'STOCK ADJUSTMENT',
                    location1: $location ?: 'SELLING AREA',
                    itemCost: $item->unit_cost_net,
                    userId: $userId,
                    sourceType: $sa->getMorphClass(),
                    sourceId: $sa->id,
                    sourceLineId: $line->id,
                ));

                $item->{$field} = ($item->{$field} ?? 0) + $qtyImpact;
                $item->save();
            }

            $sa->doc_status_id = DocStatus::idFor('POSTED');
            $sa->posted_at = now();
            $sa->updated_by = $userId;
            $sa->save();

            return $sa;
        });
    }
}
