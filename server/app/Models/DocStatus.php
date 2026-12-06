<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Collection;

class DocStatus extends Model
{
    protected $guarded = [];

    /**
     * In-process cache of the entire doc_statuses table.
     *
     * The lookup table is tiny (~10 rows) and read-mostly, so we just hold
     * the whole thing in memory once per request. Cleared via flushCache()
     * after seeding/migration in tests.
     */
    protected static ?Collection $cache = null;

    public static function all($columns = ['*']): Collection
    {
        return static::cached();
    }

    /**
     * Resolve a status name (e.g. 'OPEN') to its row id.
     * Returns null for unknown / null / blank input.
     */
    public static function idFor(?string $name): ?int
    {
        if ($name === null || trim($name) === '') {
            return null;
        }

        return static::cached()->firstWhere('name', trim($name))?->id;
    }

    /**
     * Resolve an id back to its status name.
     */
    public static function nameFor(?int $id): ?string
    {
        if ($id === null) {
            return null;
        }

        return static::cached()->firstWhere('id', $id)?->name;
    }

    /**
     * Map of name => id, useful for bulk operations.
     */
    public static function nameToIdMap(): array
    {
        return static::cached()->pluck('id', 'name')->all();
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
