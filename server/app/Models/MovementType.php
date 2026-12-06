<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Collection;

/**
 * Lookup table for item_histories movement type codes.
 *
 * Each row represents a legacy numeric code (e.g. '206' = Sales Invoice)
 * that categorises what kind of inventory movement created a history record.
 *
 * Same in-process cache pattern as DocStatus / PayStatus.
 */
class MovementType extends Model
{
    protected $guarded = [];

    protected static ?Collection $cache = null;

    public static function all($columns = ['*']): Collection
    {
        return static::cached();
    }

    /**
     * Resolve a legacy TRTYPE code (e.g. '206') to its row id.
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
     * Resolve an id back to its code string.
     */
    public static function codeFor(?int $id): ?string
    {
        if ($id === null) {
            return null;
        }

        return static::cached()->firstWhere('id', $id)?->code;
    }

    /**
     * Resolve an id back to its human-readable name.
     */
    public static function nameFor(?int $id): ?string
    {
        if ($id === null) {
            return null;
        }

        return static::cached()->firstWhere('id', $id)?->name;
    }

    /**
     * Map of code => id, useful for bulk operations.
     */
    public static function codeToIdMap(): array
    {
        return static::cached()->pluck('id', 'code')->all();
    }

    public static function flushCache(): void
    {
        static::$cache = null;
    }

    protected static function cached(): Collection
    {
        return static::$cache ??= static::query()->orderBy('display_order')->get();
    }
}
