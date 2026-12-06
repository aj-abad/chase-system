<?php

namespace App\Services;

use App\Models\CreditMemoItem;
use App\Models\DocStatus;
use App\Models\SalesInvoice;
use App\Models\SalesInvoiceItem;
use Illuminate\Support\Collection;

/**
 * Return-eligibility for sales-invoice lines — the basis of the SI-scoped credit
 * memo. A customer return may only credit back what was invoiced and not yet
 * returned, mirroring the legacy RETAMT/RETQTY eligibility filter (Sales.md:93).
 *
 * Remaining returnable qty for an invoice line (in that line's UOM) is:
 *     invoiced qty - already-returned qty - qty reserved by OPEN credit memos
 *
 * `sales_invoice_items.return_qty` carries the committed returns: the migrated
 * legacy total plus everything posted by the new app (maintained on CM
 * post/unpost). OPEN credit memos are not yet in return_qty, so their lines are
 * counted separately as reservations — otherwise two OPEN memos could each be
 * created returning the full invoiced qty and then both post, over-returning.
 */
class SalesInvoiceReturnService
{
    /**
     * The POSTED invoice's lines that still have something left to return.
     *
     * @return Collection<int, array<string, mixed>>
     */
    public static function returnableLines(SalesInvoice $si, ?int $excludeCmId = null): Collection
    {
        $reserved = self::openReservedByLine($si->id, $excludeCmId);

        return $si->items()
            ->with('item:id,code,description,short_description')
            ->orderBy('line_number')
            ->get()
            ->map(fn (SalesInvoiceItem $line) => [
                'si_rec_no' => $line->id,
                'line_number' => $line->line_number,
                'item_id' => $line->item_id,
                'item_code' => $line->item?->code,
                'item_description' => $line->item_description ?? $line->item?->short_description ?? $line->item?->description,
                'uom' => $line->uom,
                'conversion' => (float) ($line->conversion ?? 1),
                'price' => (float) ($line->price ?? 0),
                'invoiced_qty' => (float) ($line->qty ?? 0),
                'returned_qty' => (float) ($line->return_qty ?? 0),
                'remaining_qty' => self::remaining($line, $reserved[$line->id] ?? 0.0),
            ])
            ->filter(fn ($l) => $l['remaining_qty'] > 0)
            ->values();
    }

    /**
     * Remaining returnable qty for one invoice line, in that line's UOM.
     */
    public static function remaining(SalesInvoiceItem $line, float $reserved = 0.0): float
    {
        return round((float) ($line->qty ?? 0) - (float) ($line->return_qty ?? 0) - $reserved, 2);
    }

    /**
     * Qty reserved per SI line by OPEN credit memos (not yet committed to
     * return_qty, not cancelled/posted). Optionally exclude one CM — the memo
     * being edited, so it does not reserve against itself.
     *
     * @return array<int, float> si_rec_no => reserved qty
     */
    public static function openReservedByLine(int $siId, ?int $excludeCmId = null): array
    {
        $siLineIds = SalesInvoiceItem::where('sales_invoice_id', $siId)->pluck('id');
        if ($siLineIds->isEmpty()) {
            return [];
        }

        return CreditMemoItem::query()
            ->whereIn('si_rec_no', $siLineIds)
            ->whereHas('creditMemo', function ($q) use ($excludeCmId) {
                $q->where('doc_status_id', DocStatus::idFor('OPEN'));
                if ($excludeCmId) {
                    $q->where('id', '!=', $excludeCmId);
                }
            })
            ->selectRaw('si_rec_no, sum(qty) as reserved')
            ->groupBy('si_rec_no')
            ->pluck('reserved', 'si_rec_no')
            ->map(fn ($v) => (float) $v)
            ->toArray();
    }
}
