<?php

namespace App\Services;

use App\Models\PurchaseOrder;
use App\Models\StockReceiving;
use Illuminate\Validation\ValidationException;

class PoReceivingGuard
{
    /** Remaining ordered pieces per item; printed receipts still consume the PO. */
    public static function remaining(PurchaseOrder $po, ?int $exceptReceipt = null): array
    {
        $remaining = [];
        foreach ($po->items as $line) {
            $remaining[$line->item_id] = ($remaining[$line->item_id] ?? 0) + (float) $line->qty * max(1, (float) $line->conversion);
        }
        $receipts = StockReceiving::where('po_number', $po->id)->withStatuses(['POSTED', 'PRINTED'])
            ->when($exceptReceipt, fn ($q) => $q->where('id', '!=', $exceptReceipt))->with('items')->get();
        foreach ($receipts as $receipt) {
            foreach ($receipt->items as $line) {
                $remaining[$line->item_id] = ($remaining[$line->item_id] ?? 0) - (float) $line->qty * max(1, (float) $line->conversion);
            }
        }

        return $remaining;
    }

    /** Validate item membership, supplier and cumulative quantities in pieces. */
    public static function validate(StockReceiving $receipt): void
    {
        if (! $receipt->po_number || ! ($po = PurchaseOrder::find($receipt->po_number))) {
            return; // historical receipts can reference POs outside the imported snapshot
        }
        if (! in_array($po->doc_status_name, ['POSTED', 'PRINTED'], true)) {
            throw ValidationException::withMessages(['po_number' => 'Purchase order must be POSTED and open for receiving.']);
        }
        if ((int) $receipt->supplier_id !== (int) $po->supplier_id) {
            throw ValidationException::withMessages(['supplier_id' => 'Receiving supplier must match the purchase order.']);
        }
        if ($po->items->isEmpty()) {
            return;
        }
        $remaining = self::remaining($po, $receipt->id);
        foreach ($receipt->items as $index => $line) {
            $id = $line->item_id;
            $pieces = (float) $line->qty * max(1, (float) $line->conversion);
            if (! array_key_exists($id, $remaining)) {
                throw ValidationException::withMessages(["items.{$index}.item_id" => 'This item is not on the purchase order.']);
            }
            $remaining[$id] -= $pieces;
            if ($remaining[$id] < -0.005) {
                throw ValidationException::withMessages(["items.{$index}.qty" => 'Quantity exceeds the outstanding purchase order quantity for this item.']);
            }
        }
    }
}
