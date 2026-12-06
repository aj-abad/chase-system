<?php

namespace App\Services;

use App\Models\Item;
use App\Models\ItemHistory;
use App\Models\MovementType;
use Illuminate\Support\Facades\DB;

/**
 * Appends item_histories ledger rows when inventory documents post, and removes
 * them on unpost/cancel. This is the live half of the item ledger — historical
 * rows arrive via EtlHistories; without this the ledger freezes at the ETL
 * cutover (every costing/off-take/gross-profit report reads item_histories).
 *
 * USAGE CONTRACT (read before wiring a new post service):
 *   - Call {@see record()} from INSIDE the post service's DB::transaction().
 *   - The $item MUST already be locked (Item::lockForUpdate()).
 *   - Call it BEFORE mutating the item's stock_* columns — begin_inventory is
 *     read from the item's current (pre-mutation) on-hand and end_inventory is
 *     begin + the signed delta. Calling after the mutation double-counts.
 *   - Pass a sign/qty/conversion that match the stock mutation the post applies.
 */
class ItemHistoryWriter
{
    /**
     * Record one movement. Returns the created ledger row.
     */
    public static function record(Item $item, MovementContext $ctx): ItemHistory
    {
        $begin = self::onHand($item);
        $delta = $ctx->affectsOnHand
            ? ($ctx->sign === '-' ? -1.0 : 1.0) * abs($ctx->qty) * $ctx->conversion
            : 0.0;

        return ItemHistory::create([
            'control_no' => self::nextControlNo(),
            'item_id' => $item->id,
            'movement_type_id' => MovementType::idFor($ctx->movementTypeCode),
            'transaction_date' => $ctx->transactionDate ?? now()->toDateString(),
            'transaction_time' => self::clarionTime(),
            'transaction_status' => 'POSTED',
            'transaction_description' => $ctx->description,
            'doc_no' => $ctx->docNo,
            'doc_date' => $ctx->docDate,
            'qty' => abs($ctx->qty),
            'uom' => $ctx->uom,
            'conversion' => $ctx->conversion,
            'sign' => $ctx->sign,
            'begin_inventory' => $begin,
            'end_inventory' => $begin + $delta,
            'location_1' => $ctx->location1,
            'location_2' => $ctx->location2,
            'item_cost' => $ctx->itemCost,
            'item_price' => $ctx->itemPrice,
            'created_by_id' => $ctx->userId,
            'posted_by_id' => $ctx->userId,
            'source_type' => $ctx->sourceType,
            'source_id' => $ctx->sourceId,
            'source_line_id' => $ctx->sourceLineId,
        ]);
    }

    /**
     * Reverse a document's ledger rows on unpost/cancel — deletes every row
     * emitted by the given source. Matches the (source_type, source_id) index.
     * Returns the number of rows removed.
     */
    public static function reverse(string $sourceType, int|string $sourceId): int
    {
        return ItemHistory::query()
            ->where('source_type', $sourceType)
            ->where('source_id', $sourceId)
            ->delete();
    }

    /**
     * Total physical on-hand across the three stocking locations.
     */
    public static function onHand(Item $item): float
    {
        return (float) ($item->stock_stockroom ?? 0)
            + (float) ($item->stock_selling_area ?? 0)
            + (float) ($item->stock_bad_order ?? 0);
    }

    /**
     * Next global control number from the sequence seeded at migration time
     * (continues the legacy running series without colliding with ETL rows).
     */
    private static function nextControlNo(): int
    {
        return (int) DB::selectOne("select nextval('item_histories_control_no_seq') as v")->v;
    }

    /**
     * Current time as a legacy Clarion standard-time integer: hundredths of a
     * second since midnight, offset by 1 (range 1..8_640_000).
     */
    private static function clarionTime(): int
    {
        $now = now();

        return ($now->hour * 3600 + $now->minute * 60 + $now->second) * 100 + 1;
    }
}
