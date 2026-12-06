<?php

namespace App\Models\Concerns;

use App\Models\DiscountTag;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Mixin for models with a `discount_tag_id` FK to `discount_tags`.
 *
 * Records who shoulders the document's or line's customer discount.
 *
 * Adds:
 *   - `discountTag()` BelongsTo relation
 *   - `discount_charge` virtual attribute ('INHOUSE' | 'SUPPLIER' | null)
 *   - `withDiscountCharge($charge)` query scope
 *
 * Usage:
 *   class SalesInvoiceItem extends Model {
 *       use HasDiscountTag;
 *   }
 *
 *   SalesInvoiceItem::withDiscountCharge('SUPPLIER')->get();
 *
 * To set the tag from a label:
 *   $line->discount_tag_id = DiscountTag::idForCharge('SUPPLIER');
 *
 * `discount_charge` is the wire vocabulary the API and client speak — it
 * matches customer_discounts.funding_source ('INHOUSE'/'SUPPLIER'). The numeric
 * legacy code stays server-side behind DiscountTag::codeFor().
 *
 * The lookup is cached in-process, so the accessor does not hit the DB.
 */
trait HasDiscountTag
{
    /**
     * Boot hook: append `discount_charge` to the model's JSON so the frontend
     * can render it without eager-loading the relation.
     */
    public function initializeHasDiscountTag(): void
    {
        $this->appends = array_merge($this->appends ?? [], ['discount_charge']);
    }

    public function discountTag(): BelongsTo
    {
        return $this->belongsTo(DiscountTag::class);
    }

    /**
     * Read-only virtual attribute returning the charge-to label.
     * Null for untagged rows — legacy '0' carries no attribution.
     */
    protected function discountCharge(): Attribute
    {
        return Attribute::make(
            get: fn () => DiscountTag::chargeFor($this->discount_tag_id),
        )->shouldCache();
    }

    /**
     * Filter to one charge-to bucket.
     *
     * A blank value is a no-op (the "All" case). 'UNTAGGED' selects rows with
     * no tag. An unrecognised label produces no rows rather than silently
     * matching everything — a typo must not read as a valid total.
     */
    public function scopeWithDiscountCharge(Builder $query, ?string $charge): Builder
    {
        if ($charge === null || trim($charge) === '') {
            return $query;
        }

        $table = $query->getModel()->getTable();

        if (strtoupper(trim($charge)) === 'UNTAGGED') {
            return $query->whereNull("{$table}.discount_tag_id");
        }

        return $query->where("{$table}.discount_tag_id", DiscountTag::idForCharge($charge) ?? -1);
    }
}
