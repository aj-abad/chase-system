<?php

namespace App\Services;

use App\Models\DocStatus;
use App\Models\Item;
use App\Models\PurchaseOrder;
use App\Models\StockReceiving;
use Illuminate\Support\Facades\DB;

class StockReceivingPostService
{
    /** Location enum value -> the item stock column it tracks. */
    private const STOCK_COLUMN = [
        'STOCKROOM' => 'stock_stockroom',
        'SELLING AREA' => 'stock_selling_area',
        'BAD ORDER' => 'stock_bad_order',
    ];

    /** Resolve the receiving's location to its stock column (defaults to stockroom). */
    private static function match(?string $location): string
    {
        return self::STOCK_COLUMN[$location] ?? 'stock_stockroom';
    }

    /**
     * Post a stock receiving — increments the header-location inventory for each
     * line (honoring `location`; SELLING-AREA receivings exist in live data).
     */
    public static function post(StockReceiving $rr, ?int $userId = null): StockReceiving
    {
        if ($rr->doc_status_name !== 'OPEN') {
            throw new \RuntimeException('Only OPEN stock receivings can be posted.');
        }

        $rr->load(['items', 'supplier']);

        return DB::transaction(function () use ($rr, $userId) {
            $rr = StockReceiving::lockForUpdate()->findOrFail($rr->id);
            if ($rr->doc_status_name !== 'OPEN') {
                throw new \RuntimeException('Only OPEN stock receivings can be posted.');
            }
            if ($rr->po_number) {
                PurchaseOrder::whereKey($rr->po_number)->lockForUpdate()->first();
            }
            $rr->load(['items', 'supplier']);
            if ($rr->scan_started_at && ! $rr->scan_completed_at) {
                throw new \RuntimeException('Finish the receiving scan before posting.');
            }
            PoReceivingGuard::validate($rr);
            if (! $rr->po_number || ! PurchaseOrder::find($rr->po_number)?->items()->exists()) {
                self::guardPoCompleteness($rr);
            }
            // 1. Increment stockroom inventory for each line + append item-ledger rows
            $description = 'STOCK RECEIVING ('.($rr->supplier?->code ?? '').' - '.($rr->supplier?->name ?? '').')';
            $docNo = (int) ($rr->id);

            foreach ($rr->items as $line) {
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
                    movementTypeCode: '202',
                    sign: '+',
                    qty: (float) ($line->qty ?? 0),
                    conversion: (float) ($line->conversion ?? 1),
                    uom: $line->uom,
                    docNo: $docNo,
                    docDate: $rr->rr_date,
                    description: $description,
                    location1: $rr->location ?? 'STOCKROOM',
                    itemCost: $line->unit_net_cost ?? $item->unit_cost_net,
                    itemPrice: $line->price,
                    userId: $userId,
                    sourceType: $rr->getMorphClass(),
                    sourceId: $rr->id,
                    sourceLineId: $line->id,
                ));

                $field = self::match($rr->location);
                $item->{$field} = ($item->{$field} ?? 0) + $qtyImpact;
                $item->save();
            }

            // 2. Recalculate header totals
            $rr->rr_amount = $rr->items->sum('rr_item_cost');
            $rr->rr_vat = round(($rr->rr_amount ?? 0) - (($rr->rr_amount ?? 0) / 1.12), 2);
            $rr->rr_qty = $rr->items->sum('qty');

            // 3. Update linked PO receipt fields
            if ($rr->po_number) {
                $po = PurchaseOrder::find($rr->po_number);

                if ($po) {
                    // Accumulate across every posted receipt against this PO.
                    // Assigning the current receipt's figures (as this did) made a
                    // PO delivered in two drops report only the second one, which
                    // in turn made any completeness check wrong.
                    [$receivedQty, $receivedAmount] = self::receivedAgainst($po, $rr);

                    $po->rr_no = $rr->id;
                    $po->rr_date = $rr->rr_date;
                    $po->rr_amount = $receivedAmount;
                    $po->rr_qty = $receivedQty;
                    $po->updated_by = $userId;
                    $po->save();
                }
            }

            // 4. Finalize
            $rr->doc_status_id = DocStatus::idFor('POSTED');
            $rr->updated_by = $userId;
            $rr->save();

            return $rr;
        });
    }

    /**
     * Over-receipt tolerance, in base units. Deliveries are counted by hand and
     * a fractional overage is a rounding artefact, not a real extra case.
     */
    private const OVER_RECEIPT_TOLERANCE = 0.01;

    /**
     * Legacy's "P.O. already received!" — refuse a receipt that would take a
     * purchase order past what was ordered.
     *
     * Without this, a duplicate delivery note books the same goods twice: stock
     * goes up, the supplier is owed twice, and nothing complains. Receiving
     * short is fine (that is an UNDER delivery); receiving long is not.
     */
    private static function guardPoCompleteness(StockReceiving $rr): void
    {
        if (! $rr->po_number) {
            return;
        }

        $po = PurchaseOrder::find($rr->po_number);
        if (! $po) {
            return;
        }

        $ordered = (float) ($po->po_qty ?? 0);
        if ($ordered <= 0) {
            return;     // nothing to measure against
        }

        [$alreadyReceived] = self::receivedAgainst($po, null);
        $incoming = (float) $rr->items->sum('qty');
        $outstanding = round($ordered - $alreadyReceived, 2);

        if ($outstanding <= self::OVER_RECEIPT_TOLERANCE) {
            throw new \RuntimeException("P.O. already received! P.O. #{$po->id} is complete ({$alreadyReceived} of {$ordered}).");
        }

        if ($incoming - $outstanding > self::OVER_RECEIPT_TOLERANCE) {
            throw new \RuntimeException(
                "Over-receipt on P.O. #{$po->id}: {$incoming} received against {$outstanding} outstanding. Close the P.O. or correct the quantity."
            );
        }
    }

    /**
     * Quantity and amount received against a purchase order across every posted
     * receipt, optionally including one that is mid-post and not yet POSTED.
     *
     * @return array{0: float, 1: float}
     */
    private static function receivedAgainst(PurchaseOrder $po, ?StockReceiving $including): array
    {
        $posted = StockReceiving::query()
            ->where('po_number', $po->id)
            ->withStatuses(['POSTED', 'PRINTED'])
            ->when($including, fn ($q) => $q->where('id', '!=', $including->id))
            ->get(['rr_qty', 'rr_amount']);

        $qty = (float) $posted->sum('rr_qty');
        $amount = (float) $posted->sum('rr_amount');

        if ($including) {
            $qty += (float) ($including->rr_qty ?? 0);
            $amount += (float) ($including->rr_amount ?? 0);
        }

        return [round($qty, 2), round($amount, 2)];
    }
}
