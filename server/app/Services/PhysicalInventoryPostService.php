<?php

namespace App\Services;

use App\Models\DocStatus;
use App\Models\Item;
use App\Models\PhysicalInventory;
use Illuminate\Support\Facades\DB;

class PhysicalInventoryPostService
{
    /** Header location enum value -> the item stock column it overwrites. */
    private const STOCK_COLUMN = [
        'STOCKROOM' => 'stock_stockroom',
        'SELLING AREA' => 'stock_selling_area',
        'BAD ORDER' => 'stock_bad_order',
    ];

    /**
     * Post a physical inventory — OVERWRITES the item's header-location stock to
     * the counted value (`final_count`, falling back to `counted_qty`), not a
     * delta. Each line records its pre-count on-hand as `system_qty` and the
     * signed `variance`; the ledger row (type 212) records the same signed
     * variance. {@see PhysicalInventoryUnpostService} relies on `system_qty` being
     * the on-hand captured here to restore stock on unpost.
     */
    public static function post(PhysicalInventory $pi, ?int $userId = null): PhysicalInventory
    {
        if ($pi->doc_status_name !== 'OPEN') {
            throw new \RuntimeException('Only OPEN physical inventories can be posted.');
        }

        $pi->load('items');

        return DB::transaction(function () use ($pi, $userId) {
            $location = strtoupper(trim($pi->location ?? ''));
            $docNo = (int) ($pi->id);

            $field = self::STOCK_COLUMN[$location] ?? 'stock_selling_area';

            foreach ($pi->items as $line) {
                if (! $line->item_id) {
                    continue;
                }

                $item = Item::lockForUpdate()->find($line->item_id);
                if (! $item) {
                    continue;
                }

                // Use final_count if set, otherwise use counted_qty.
                $finalCount = (float) ($line->final_count ?? $line->counted_qty);

                // The pre-count on-hand captured at post time — this is exactly
                // what unpost restores the stock column to (post overwrites it).
                $systemQty = (float) ($item->{$field} ?? 0);

                // Variance = how much this count moves the counted location's
                // stock. Recorded as the signed delta (counts are absolute
                // base-unit values); ledger + line snapshot use the same figure.
                $variance = $finalCount - $systemQty;

                // Item-ledger row — before the stock is overwritten (begin = pre-state).
                ItemHistoryWriter::record($item, new MovementContext(
                    movementTypeCode: '212',
                    sign: $variance < 0 ? '-' : '+',
                    qty: abs($variance),
                    conversion: 1.0,
                    uom: $line->uom,
                    docNo: $docNo,
                    docDate: $pi->doc_date,
                    description: 'PHYSICAL INVENTORY VARIANCE',
                    location1: $location ?: 'SELLING AREA',
                    itemCost: $item->unit_cost_net,
                    userId: $userId,
                    sourceType: $pi->getMorphClass(),
                    sourceId: $pi->id,
                    sourceLineId: $line->id,
                ));

                // Overwrite item stock to match the final count.
                $item->{$field} = $finalCount;
                $item->save();

                // Snapshot the captured pre-count on-hand + signed variance.
                $line->system_qty = $systemQty;
                $line->variance = $variance;
                $line->save();
            }

            $pi->doc_status_id = DocStatus::idFor('POSTED');
            $pi->posted_by_id = $userId;
            $pi->posted_at = now();
            $pi->updated_by = $userId;
            $pi->save();

            return $pi;
        });
    }
}
