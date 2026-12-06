<?php

namespace App\Services;

use App\Models\DocStatus;
use App\Models\Item;
use App\Models\PurchaseOrder;
use App\Models\StockReceiving;
use Illuminate\Support\Facades\DB;

/**
 * Reverse a posted stock receiving — the inverse of {@see StockReceivingPostService}.
 * Removes the stockroom inventory the post added, deletes the appended item-ledger
 * rows, and clears the linked PO's receipt fields. Refuses once a payment has been
 * recorded against the receiving.
 */
class StockReceivingUnpostService
{
    /** Location enum value -> the item stock column it tracks. */
    private const STOCK_COLUMN = [
        'STOCKROOM' => 'stock_stockroom',
        'SELLING AREA' => 'stock_selling_area',
        'BAD ORDER' => 'stock_bad_order',
    ];

    private static function match(?string $location): string
    {
        return self::STOCK_COLUMN[$location] ?? 'stock_stockroom';
    }

    public static function unpost(StockReceiving $rr, ?string $reason = null, ?int $userId = null): StockReceiving
    {
        if (! in_array($rr->doc_status_name, ['POSTED', 'PRINTED'], true)) {
            throw new \RuntimeException('Only POSTED stock receivings can be unposted.');
        }

        return DB::transaction(function () use ($rr, $reason, $userId) {
            // Lock + re-assert under the row lock so concurrent unposts can't
            // double-reverse the same receiving's stock.
            $rr = StockReceiving::lockForUpdate()->findOrFail($rr->id);
            if (! in_array($rr->doc_status_name, ['POSTED', 'PRINTED'], true)) {
                throw new \RuntimeException('Only POSTED stock receivings can be unposted.');
            }
            if ((float) ($rr->pay_amount ?? 0) > 0) {
                throw new \RuntimeException('Cannot unpost, a payment has already been recorded against this receiving.');
            }

            $rr->load('items');

            // Post added the received qty to stockroom; unpost removes it again
            // (mirrors the post's stock mutation exactly).
            foreach ($rr->items as $line) {
                if (! $line->item_id) {
                    continue;
                }

                $item = Item::lockForUpdate()->find($line->item_id);
                if (! $item) {
                    continue;
                }

                $qtyImpact = (float) ($line->qty ?? 0) * (float) ($line->conversion ?? 1);
                $field = self::match($rr->location);
                $item->{$field} = ($item->{$field} ?? 0) - $qtyImpact;
                $item->save();
            }

            ItemHistoryWriter::reverse($rr->getMorphClass(), $rr->id);

            // Clear the linked PO's receipt fields. The delivery_status revert
            // that used to live here is gone (delivery_status dropped) — PO
            // receipt state is derived from qty vs rr_qty. Phase 2 makes this
            // subtract rather than blank-out so multi-RR POs unpost correctly.
            if ($rr->po_number) {
                $po = PurchaseOrder::find($rr->po_number);

                if ($po) {
                    $po->rr_no = null;
                    $po->rr_date = null;
                    $po->rr_amount = null;
                    $po->rr_qty = null;
                    $po->updated_by = $userId;
                    $po->save();
                }
            }

            $rr->doc_status_id = DocStatus::idFor('OPEN');
            $rr->updated_by = $userId;
            $rr->save();

            $rr->logAuditAction(
                'unposted',
                ['doc_status' => 'POSTED'],
                ['doc_status' => 'OPEN'],
                $reason ? ['reason' => $reason] : [],
            );

            return $rr;
        });
    }
}
