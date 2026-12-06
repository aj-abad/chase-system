<?php

namespace App\Services;

use App\Models\Item;
use App\Models\VanLoading;
use Illuminate\Support\Facades\DB;

/**
 * Van-loading (truck-sales / consignment) stock + item-ledger accounting.
 *
 * Consignment model (SME-confirmed 2026-06-17 — "decrement-full / credit-actual"):
 *   - release(): the FULL loaded qty leaves warehouse on-hand (goods physically
 *     on the van). Emits a Truck Sales Invoice (217) stock-OUT ledger row.
 *   - recordReturns(): the ACTUAL returned qty is credited back to warehouse
 *     on-hand. Emits a Salesman Return (307) stock-IN ledger row.
 *   - Net over the cycle = only the sold qty is gone (loaded 10, returned 6 →
 *     on-hand drops by 4).
 *
 * `release` and `recordReturns` are the only stock-moving transitions: post() is
 * a status-only finalize and unpost() reverses status only, so neither emits or
 * reverses ledger rows. Cancel/destroy are reachable only before release, so no
 * reversal path is needed here.
 */
class VanLoadingPostService
{
    /** Location enum value -> the item stock column it tracks. */
    private const STOCK_COLUMN = [
        'STOCKROOM' => 'stock_stockroom',
        'SELLING AREA' => 'stock_selling_area',
        'BAD ORDER' => 'stock_bad_order',
    ];

    /** Resolve a location to its stock column (defaults to stockroom). */
    private static function match(?string $location): string
    {
        return self::STOCK_COLUMN[$location] ?? 'stock_stockroom';
    }

    /**
     * Release van for delivery — decrements warehouse stock by the full loaded
     * qty for every line (goods leave onto the van) and seeds one return row per
     * line defaulted to "everything came back".
     */
    public static function release(VanLoading $vl, ?int $userId = null): VanLoading
    {
        if (! in_array($vl->status, ['OPEN', 'LOADING'])) {
            throw new \RuntimeException('Only OPEN or LOADING van loadings can be released.');
        }

        $vl->load('lines');

        return DB::transaction(function () use ($vl, $userId) {
            $docNo = (int) ($vl->id);

            foreach ($vl->lines as $line) {
                if (! $line->item_id) {
                    continue;
                }

                $item = Item::lockForUpdate()->find($line->item_id);
                if (! $item) {
                    continue;
                }

                $field = self::match($line->location);
                $qty = (float) ($line->qty ?? 0);
                $conv = (float) ($line->conversion ?? 1);

                // Item-ledger row — BEFORE the stock mutation so begin_inventory
                // reads the pre-state. Truck Sales Invoice (217) stock-OUT: the
                // full load leaves the warehouse for the van.
                ItemHistoryWriter::record($item, new MovementContext(
                    movementTypeCode: '217',
                    sign: '-',
                    qty: $qty,
                    conversion: $conv,
                    uom: $line->uom,
                    docNo: $docNo,
                    docDate: $vl->delivery_date,
                    description: 'VAN LOADING RELEASE',
                    location1: $line->location,
                    itemCost: $line->van_unit_cost ?? $item->unit_cost_net,
                    itemPrice: $line->van_unit_price,
                    userId: $userId,
                    sourceType: $vl->getMorphClass(),
                    sourceId: $vl->id,
                    sourceLineId: $line->id,
                ));

                $item->{$field} = ($item->{$field} ?? 0) - ($qty * $conv);
                $item->save();
            }

            // Seed one return row per line. `in_qty` is the DISPLAY default
            // (everything came back — encoder edits it down to actual returns);
            // `credited_in_qty` is the stock baseline and stays 0 because release
            // credited nothing back yet — recordReturns applies the real credit.
            foreach ($vl->lines as $line) {
                $vl->returns()->create([
                    'line_number' => $line->line_number,
                    'item_id' => $line->item_id,
                    'item_description' => $line->item_description,
                    'out_qty' => $line->qty,
                    'out_uom' => $line->uom,
                    'out_conv' => $line->conversion,
                    'out_price' => $line->van_unit_price,
                    'out_amount' => $line->van_invoice_price,
                    'in_qty' => $line->qty, // display default: everything returns
                    'in_uom' => $line->uom,
                    'in_conv' => $line->conversion,
                    'in_price' => $line->van_unit_price,
                    'in_amount' => $line->van_invoice_price,
                    'credited_in_qty' => 0, // nothing credited to stock yet
                    'location' => $line->location,
                    'salesman_id' => $vl->salesman_id,
                ]);
            }

            $vl->update([
                'status' => 'RELEASED',
                'updated_by' => $userId,
            ]);

            return $vl;
        });
    }

    /**
     * Record what came back from the route — sets each line's returned qty,
     * credits the change back to warehouse stock, and recomputes sold totals.
     *
     * Idempotent: the van stays RELEASED, so this can be called repeatedly to
     * correct counts. Each line credits only `in_qty - credited_in_qty` (the
     * delta since the last recording), so re-submitting the same numbers is a
     * no-op for stock.
     */
    public static function recordReturns(VanLoading $vl, array $returnData, ?int $userId = null): VanLoading
    {
        if ($vl->status !== 'RELEASED') {
            throw new \RuntimeException('Only RELEASED van loadings can have returns recorded.');
        }

        $vl->load('returns');

        return DB::transaction(function () use ($vl, $returnData, $userId) {
            $returnMap = collect($returnData)->keyBy('item_id');
            $docNo = (int) ($vl->id);

            $totalSoldQty = 0;
            $totalSoldValue = 0;
            $totalReturnAmount = 0;

            foreach ($vl->returns as $returnLine) {
                $update = $returnMap->get($returnLine->item_id);
                $outQty = (float) ($returnLine->out_qty ?? 0);

                // Actual returned qty: provided, or the consignment default —
                // an item not in the payload is assumed fully returned.
                $newInQty = $update !== null ? (float) ($update['in_qty'] ?? 0) : $outQty;

                if ($newInQty > $outQty) {
                    throw new \RuntimeException("Return qty ({$newInQty}) cannot exceed loaded qty ({$outQty}) for item #{$returnLine->item_id}.");
                }

                $inPrice = (float) ($returnLine->out_price ?? 0);
                $inAmount = round($newInQty * $inPrice, 2);
                $soldQty = $outQty - $newInQty;
                $soldAmount = round($soldQty * $inPrice, 2);

                // Credit the change to stock since the last recording. release()
                // decremented the full load and set credited_in_qty = 0, so the
                // first recording credits the actual returns; later recordings
                // credit only the difference (idempotent / re-recordable).
                $alreadyCredited = (float) ($returnLine->credited_in_qty ?? 0);
                $creditDelta = $newInQty - $alreadyCredited;

                if ($creditDelta != 0.0 && $returnLine->item_id) {
                    $item = Item::lockForUpdate()->find($returnLine->item_id);
                    if ($item) {
                        $field = self::match($returnLine->location);
                        $conv = (float) ($returnLine->out_conv ?? 1);

                        // Item-ledger row — BEFORE the stock mutation. Salesman
                        // Return (307): a positive delta is stock-IN (goods back
                        // to warehouse); a downward correction is stock-OUT.
                        ItemHistoryWriter::record($item, new MovementContext(
                            movementTypeCode: '307',
                            sign: $creditDelta >= 0 ? '+' : '-',
                            qty: abs($creditDelta),
                            conversion: $conv,
                            uom: $returnLine->in_uom ?? $returnLine->out_uom,
                            docNo: $docNo,
                            docDate: $vl->delivery_date,
                            description: 'VAN LOADING RETURN',
                            location1: $returnLine->location,
                            itemCost: $returnLine->unit_net_cost ?? $item->unit_cost_net,
                            itemPrice: $inPrice,
                            userId: $userId,
                            sourceType: $vl->getMorphClass(),
                            sourceId: $vl->id,
                            sourceLineId: $returnLine->id,
                        ));

                        $item->{$field} = ($item->{$field} ?? 0) + ($creditDelta * $conv);
                        $item->save();
                    }
                }

                $returnLine->update([
                    'in_qty' => $newInQty,
                    'in_amount' => $inAmount,
                    'credited_in_qty' => $newInQty,
                ]);

                $totalSoldQty += $soldQty;
                $totalSoldValue += $soldAmount;
                $totalReturnAmount += $inAmount;
            }

            // Return cost = VAT-exclusive portion of the returned value (÷1.12).
            $totalReturnCost = round($totalReturnAmount - ($totalReturnAmount / 1.12), 2);

            $vl->update([
                'sold_qty' => round($totalSoldQty, 2),
                'sold_value' => round($totalSoldValue, 2),
                'return_amount' => round($totalReturnAmount, 2),
                'return_cost' => $totalReturnCost,
                'updated_by' => $userId,
            ]);

            return $vl;
        });
    }

    /**
     * Finalize a released van loading after returns are processed.
     */
    public static function post(VanLoading $vl, ?int $userId = null): VanLoading
    {
        if ($vl->status !== 'RELEASED') {
            throw new \RuntimeException('Only RELEASED van loadings can be posted.');
        }

        return DB::transaction(function () use ($vl, $userId) {
            $vl->update([
                'status' => 'POSTED',
                'posted_by_id' => $userId,
                'posted_at' => now(),
                'updated_by' => $userId,
            ]);

            return $vl;
        });
    }
}
