<?php

namespace App\Services;

use App\Models\DocStatus;
use App\Models\Item;
use App\Models\MiscStockOut;
use Illuminate\Support\Facades\DB;

class MiscStockOutPostService
{
    /**
     * Post a misc stock out — decrements inventory for each line based on location.
     */
    public static function post(MiscStockOut $mso, ?int $userId = null): MiscStockOut
    {
        if ($mso->doc_status_name !== 'OPEN') {
            throw new \RuntimeException('Only OPEN misc stock out documents can be posted.');
        }

        $mso->load('items');

        return DB::transaction(function () use ($mso, $userId) {
            $location = $mso->location ?? 'SELLING AREA';
            $description = 'MISC.STOCK-OUT ('.($mso->branch_location ?? '').')';
            $docNo = (int) ($mso->id);

            foreach ($mso->items as $line) {
                if (! $line->item_id) {
                    continue;
                }

                $item = Item::lockForUpdate()->find($line->item_id);
                if (! $item) {
                    continue;
                }

                $qtyImpact = (float) ($line->qty ?? 0) * (float) ($line->conversion ?? 1);

                $field = match ($mso->location) {
                    'STOCKROOM' => 'stock_stockroom',
                    'SELLING AREA' => 'stock_selling_area',
                    default => 'stock_selling_area',
                };

                // Item-ledger row — before the stock mutation (begin = pre-state).
                ItemHistoryWriter::record($item, new MovementContext(
                    movementTypeCode: '310',
                    sign: '-',
                    qty: (float) ($line->qty ?? 0),
                    conversion: (float) ($line->conversion ?? 1),
                    uom: $line->uom,
                    docNo: $docNo,
                    docDate: $mso->doc_date,
                    description: $description,
                    location1: $location,
                    itemCost: $line->unit_net_cost ?? $item->unit_cost_net,
                    itemPrice: $line->price,
                    userId: $userId,
                    sourceType: $mso->getMorphClass(),
                    sourceId: $mso->id,
                    sourceLineId: $line->id,
                ));

                $item->{$field} = ($item->{$field} ?? 0) - $qtyImpact;
                $item->save();
            }

            $mso->doc_status_id = DocStatus::idFor('POSTED');
            $mso->posted_at = now();
            $mso->updated_by = $userId;
            $mso->save();

            return $mso;
        });
    }
}
