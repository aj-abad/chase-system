<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Collection;

/**
 * Lookup table for the disc_tag / discount_tag domain — legacy DISCTAG.
 *
 * Records who shoulders a customer discount: the company ("In-House") or the
 * supplier. Supplier-shouldered discounts are the basis for billing the
 * principal back, which is why the distinction is tracked at all. The tag
 * never affects arithmetic — it only decides which bucket a discount amount
 * lands in on the claim reports (SREPT036/037/038).
 *
 * Legacy stored the fact redundantly as DISCTAG ('1'/'2') alongside DISCSTR
 * ('INHOUSE'/'SUPPLIER'); this lookup unifies both under `discount_tag_id`.
 *
 * `code` holds the legacy DISCTAG value and is the ETL join key — it never
 * leaves the server. `name` is the label the UI renders. The app layer speaks
 * the CUSTDISC vocabulary via idForCharge()/chargeFor(), matching
 * customer_discounts.funding_source ('INHOUSE'/'SUPPLIER'), which agrees with
 * the stored line tag on 99.9% of tagged sales-invoice lines.
 *
 * Note: DISCSTR means different things on different legacy tables. On CUSTDISC
 * it is the funding source; on TSI2 (sales_invoice_items.discount_string) it is
 * a rendered *rate* label like '3%' or '2% 1% 1%'. Only DISCTAG is the tag.
 *
 * Same in-process cache pattern as DocStatus / PayStatus / MovementType.
 */
class DiscountTag extends Model
{
    protected $guarded = [];

    /** Legacy DISCSTR label => DISCTAG code. The redundant pair, normalized once. */
    public const CHARGE_TO_CODE = [
        'INHOUSE' => '1',
        'SUPPLIER' => '2',
    ];

    protected static ?Collection $cache = null;

    public static function all($columns = ['*']): Collection
    {
        return static::cached();
    }

    /**
     * Resolve a legacy DISCTAG value ('0', '1', '2') to its row id.
     * Returns null for unknown / null / blank input.
     */
    public static function idFor(?string $code): ?int
    {
        if ($code === null || trim($code) === '') {
            return null;
        }

        return static::cached()->firstWhere('code', trim($code))?->id;
    }

    /**
     * Resolve a charge-to label to its row id.
     *
     * Accepts the DISCSTR vocabulary in any casing or hyphenation — 'INHOUSE',
     * 'In-House', 'in house' all resolve — because funding_source is free text
     * populated by ETL from legacy data.
     */
    public static function idForCharge(?string $charge): ?int
    {
        $key = static::normalizeCharge($charge);

        return $key === null ? null : static::idFor(self::CHARGE_TO_CODE[$key]);
    }

    /**
     * Resolve an id back to its charge-to label ('INHOUSE' | 'SUPPLIER').
     * Returns null for the untagged row and for unknown ids.
     */
    public static function chargeFor(?int $id): ?string
    {
        $code = static::codeFor($id);
        if ($code === null) {
            return null;
        }

        $label = array_search($code, self::CHARGE_TO_CODE, true);

        return $label === false ? null : $label;
    }

    /** Resolve an id back to its legacy DISCTAG code. */
    public static function codeFor(?int $id): ?string
    {
        if ($id === null) {
            return null;
        }

        return static::cached()->firstWhere('id', $id)?->code;
    }

    /** Resolve an id back to its display name. */
    public static function nameFor(?int $id): ?string
    {
        if ($id === null) {
            return null;
        }

        return static::cached()->firstWhere('id', $id)?->name;
    }

    /**
     * Map of code => id, useful for bulk operations.
     *
     * PHP coerces the numeric-string codes to int keys ('1' becomes 1);
     * lookups by either form resolve, but do not assume string keys.
     *
     * @return array<int|string, int>
     */
    public static function codeToIdMap(): array
    {
        return static::cached()->pluck('id', 'code')->all();
    }

    public static function flushCache(): void
    {
        static::$cache = null;
    }

    /** 'In-House' / ' inhouse ' / 'IN HOUSE' => 'INHOUSE'; unknown => null. */
    private static function normalizeCharge(?string $charge): ?string
    {
        if ($charge === null) {
            return null;
        }

        $key = strtoupper((string) preg_replace('/[\s\-_]+/', '', trim($charge)));

        return isset(self::CHARGE_TO_CODE[$key]) ? $key : null;
    }

    protected static function cached(): Collection
    {
        return static::$cache ??= static::query()->orderBy('display_order')->get();
    }
}
