<?php

namespace App\Services;

use App\Models\DocStatus;
use App\Models\Item;
use App\Models\MiscStockIn;
use Illuminate\Support\Facades\DB;

class MiscStockInPostService
{
    /**
     * Post a misc stock in — increments inventory for each line based on location.
     */
    public static function post(MiscStockIn $msi, ?int $userId = null): MiscStockIn
    {
        if ($msi->doc_status_name !== 'OPEN') {
            throw new \RuntimeException('Only OPEN misc stock in documents can be posted.');
        }

        $msi->load('items');

        return DB::transaction(function () use ($msi, $userId) {
            $location = $msi->location ?? 'SELLING AREA';
            $description = 'MISC.RECEIVING ('.($msi->branch_location ?? '').')';
            $docNo = (int) ($msi->id);

            foreach ($msi->items as $line) {
                if (! $line->item_id) {
                    continue;
                }

                $item = Item::lockForUpdate()->find($line->item_id);
                if (! $item) {
                    continue;
                }

                $qtyImpact = (float) ($line->qty ?? 0) * (float) ($line->conversion ?? 1);

                $field = match ($msi->location) {
                    'STOCKROOM' => 'stock_stockroom',
                    'SELLING AREA' => 'stock_selling_area',
                    default => 'stock_selling_area',
                };

                // Item-ledger row — before the stock mutation (begin = pre-state).
                ItemHistoryWriter::record($item, new MovementContext(
                    movementTypeCode: '220',
                    sign: '+',
                    qty: (float) ($line->qty ?? 0),
                    conversion: (float) ($line->conversion ?? 1),
                    uom: $line->uom,
                    docNo: $docNo,
                    docDate: $msi->doc_date,
                    description: $description,
                    location1: $location,
                    itemCost: $line->unit_net_cost ?? $item->unit_cost_net,
                    itemPrice: $line->price,
                    userId: $userId,
                    sourceType: $msi->getMorphClass(),
                    sourceId: $msi->id,
                    sourceLineId: $line->id,
                ));

                $item->{$field} = ($item->{$field} ?? 0) + $qtyImpact;
                $item->save();
            }

            $msi->doc_status_id = DocStatus::idFor('POSTED');
            $msi->posted_at = now();
            $msi->updated_by = $userId;
            $msi->save();

            return $msi;
        });
    }
}
