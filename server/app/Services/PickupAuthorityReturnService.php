<?php

namespace App\Services;

use App\Models\CreditMemoItem;
use App\Models\DocStatus;
use App\Models\PickupAuthority;
use App\Models\PickupAuthorityItem;
use Illuminate\Support\Collection;

/**
 * What a credit memo raised against a pick-up authority (APUS) may return.
 *
 * The APUS authorises the pickup of stocks from a customer; the credit memo
 * records what actually came back. Legacy kept the return inside the
 * authority — of 238,683 migrated APUS-sourced lines, 253 name an item not on
 * the authority and 336 exceed its quantity — so here it is a rule: a line
 * must be on the authority (item + UOM), for no more than what it authorised
 * less what other live credit memos against it already return.
 *
 * Lines are matched by item + UOM, as legacy did (it never linked a return
 * line to an authority line).
 */
class PickupAuthorityReturnService
{
    /** The authority's lines with what is left to return on each. */
    public static function returnableLines(PickupAuthority $pa, ?int $excludeCmId = null): Collection
    {
        $returned = self::returnedByItem($pa, $excludeCmId);

        return $pa->items()
            ->with('item:id,code,description,short_description')
            ->orderBy('line_number')
            ->get()
            ->map(function (PickupAuthorityItem $line) use ($returned) {
                $key = self::key($line->item_id, $line->uom);

                return [
                    'pa_rec_no' => $line->id,
                    'line_number' => $line->line_number,
                    'item_id' => $line->item_id,
                    'item_code' => $line->item?->code,
                    'item_description' => $line->item_description ?? $line->item?->short_description ?? $line->item?->description,
                    'uom' => $line->uom,
                    'conversion' => (float) ($line->conversion ?? 1),
                    'price' => (float) ($line->price ?? 0),
                    'price_level' => $line->price_level,
                    'discount_1' => (float) ($line->disc_1 ?? 0),
                    'discount_2' => (float) ($line->disc_2 ?? 0),
                    'discount_3' => (float) ($line->disc_3 ?? 0),
                    'discount_4' => (float) ($line->disc_4 ?? 0),
                    'discount_5' => (float) ($line->disc_5 ?? 0),
                    'return_type' => $line->ret_type,
                    'authorized_qty' => (float) ($line->qty ?? 0),
                    'returned_qty' => $returned[$key] ?? 0.0,
                    'remaining_qty' => round((float) ($line->qty ?? 0) - ($returned[$key] ?? 0.0), 2),
                ];
            })
            ->filter(fn ($l) => $l['remaining_qty'] > 0)
            ->values();
    }

    /**
     * Qty already returned against the authority per item + UOM by other live
     * (not cancelled) credit memos. Optionally exclude the memo being edited.
     *
     * @return array<string, float>
     */
    public static function returnedByItem(PickupAuthority $pa, ?int $excludeCmId = null): array
    {
        return CreditMemoItem::query()
            ->whereHas('creditMemo', function ($q) use ($pa, $excludeCmId) {
                $q->where('pickup_authority_id', $pa->id)
                    ->where('doc_status_id', '!=', DocStatus::idFor('CANCELLED'));
                if ($excludeCmId) {
                    $q->where('id', '!=', $excludeCmId);
                }
            })
            ->selectRaw('item_id, uom, sum(qty) as returned')
            ->groupBy('item_id', 'uom')
            ->get()
            ->mapWithKeys(fn ($r) => [self::key($r->item_id, $r->uom) => (float) $r->returned])
            ->toArray();
    }

    public static function key(?int $itemId, ?string $uom): string
    {
        return ((int) $itemId).'|'.strtoupper(trim((string) $uom));
    }
}
