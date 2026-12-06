<?php

namespace App\Services;

use App\Models\CreditMemo;
use App\Models\DocStatus;
use App\Models\Item;
use App\Models\PayStatus;
use App\Models\PickupAuthority;
use App\Models\SalesInvoiceItem;
use Illuminate\Support\Facades\DB;

class CreditMemoPostService
{
    /**
     * Post a credit memo — increments inventory at designated location.
     * Transaction-wrapped.
     */
    public static function post(CreditMemo $cm, ?int $userId = null): CreditMemo
    {
        if ($cm->doc_status_name !== 'OPEN') {
            throw new \RuntimeException('Only OPEN credit memos can be posted.');
        }

        $cm->load(['items', 'customer']);

        return DB::transaction(function () use ($cm, $userId) {
            // Customer return (re-stock) — append item-ledger rows.
            $description = 'CUSTOMER RETURN ('.($cm->customer?->code ?? '').' - '.($cm->customer?->name ?? '').')';
            $docNo = (int) ($cm->id);

            foreach ($cm->items as $line) {
                if (! $line->item_id) {
                    continue;
                }

                $item = Item::lockForUpdate()->find($line->item_id);
                if (! $item) {
                    continue;
                }

                $qtyImpact = (float) ($line->qty ?? 0) * (float) ($line->conversion ?? 1);
                $returnType = strtoupper($line->return_type ?? $cm->doc_type ?? 'B.O.');
                // GOOD returns to sellable stockroom; B.O./LOOSE to bad order.
                $location = $returnType === 'GOOD' ? 'STOCKROOM' : 'BAD ORDER';

                // Item-ledger row — before the stock mutation (begin = pre-state).
                ItemHistoryWriter::record($item, new MovementContext(
                    movementTypeCode: '207',
                    sign: '+',
                    qty: (float) ($line->qty ?? 0),
                    conversion: (float) ($line->conversion ?? 1),
                    uom: $line->uom,
                    docNo: $docNo,
                    docDate: $cm->cm_date,
                    description: $description,
                    location1: $location,
                    itemCost: $line->unit_net_cost ?? $item->unit_cost_net,
                    itemPrice: $line->price,
                    userId: $userId,
                    sourceType: $cm->getMorphClass(),
                    sourceId: $cm->id,
                    sourceLineId: $line->id,
                ));

                if ($returnType === 'GOOD') {
                    $item->stock_stockroom = ($item->stock_stockroom ?? 0) + $qtyImpact;
                } else {
                    // B.O. and LOOSE both go to bad order stock
                    $item->stock_bad_order = ($item->stock_bad_order ?? 0) + $qtyImpact;
                }

                $item->save();

                // Commit the returned qty against the invoice line (legacy
                // RETQTY) under a row lock — the authoritative over-return guard
                // (the create-time check is advisory; this is the real gate).
                if ($line->si_rec_no) {
                    $siLine = SalesInvoiceItem::lockForUpdate()->find($line->si_rec_no);
                    if ($siLine) {
                        $returned = (float) ($siLine->return_qty ?? 0) + (float) ($line->qty ?? 0);
                        if ($returned - (float) ($siLine->qty ?? 0) > 0.0001) {
                            throw new \RuntimeException('Cannot post: returned quantity exceeds the invoiced quantity for '.($siLine->item_description ?? 'an item').'.');
                        }
                        $siLine->return_qty = $returned;
                        $siLine->save();
                    }
                }
            }

            // Reduce the customer's AR by the return (Phase 0.6) — lowers the
            // originating invoice's outstanding balance. No-op for unlinked /
            // cash-sale CMs.
            CreditMemoArService::applyReturn($cm, $userId);

            // A return collected under a pick-up authority is the authority
            // being claimed: the goods are back. Mirrors the manual claim()
            // on the authority (UNCLAIMED -> CLAIMED, one way, audited).
            if ($cm->pickup_authority_id) {
                $pa = PickupAuthority::find($cm->pickup_authority_id);
                if ($pa && $pa->pay_status_name === 'UNCLAIMED') {
                    $pa->update(['pay_status_id' => PayStatus::idFor('CLAIMED'), 'updated_by' => $userId]);
                    $pa->logAuditAction('claimed', ['pay_status' => 'UNCLAIMED'], ['pay_status' => 'CLAIMED'], ['credit_memo_id' => $cm->id]);
                }
            }

            $cm->update([
                'doc_status_id' => DocStatus::idFor('POSTED'),
                'pay_status_id' => PayStatus::idFor('UNCLAIMED'),
                'updated_by' => $userId,
            ]);

            $cm->logAuditAction(
                'posted',
                ['doc_status' => 'OPEN'],
                ['doc_status' => 'POSTED'],
            );

            return $cm;
        });
    }
}
