<?php

namespace App\Services;

use App\Models\NumberCounter;
use Illuminate\Support\Facades\DB;

/**
 * Atomic allocator for keyed document-number series (`number_counters`).
 *
 * Fixes the legacy increment-then-read race (`UPDATE acc.look SET …_max = …_max + 1`
 * followed by a separate `SELECT`) by locking the counter row with
 * `SELECT … FOR UPDATE` and reading the post-increment value in one critical
 * section. Both methods MUST be called inside a `DB::transaction()` so the lock
 * is held until the document write commits.
 */
class NumberCounterService
{
    /**
     * Allocate the next number after the counter and any imported maximum.
     */
    public static function next(string $key, ?int $minimum = null): int
    {
        return self::allocate($key, $minimum)['value'];
    }

    /**
     * Atomically increment a counter and return both the value and the
     * human-readable code `prefix . value` (e.g. `S-10335`).
     *
     * @return array{value: int, code: string}
     */
    public static function nextCode(string $key, ?int $minimum = null): array
    {
        $allocated = self::allocate($key, $minimum);

        return [
            'value' => $allocated['value'],
            'code' => $allocated['prefix'].$allocated['value'],
        ];
    }

    /** Remember an issued number while its document is being changed. */
    public static function advanceTo(string $key, int $number): void
    {
        NumberCounter::where('key', $key)
            ->where('current_value', '<', $number)
            ->update(['current_value' => $number]);
    }

    /**
     * @return array{value: int, prefix: string}
     */
    private static function allocate(string $key, ?int $minimum): array
    {
        if (DB::transactionLevel() < 1) {
            throw new \LogicException("NumberCounterService::next() for [{$key}] must run inside a DB transaction.");
        }

        $counter = NumberCounter::where('key', $key)->lockForUpdate()->first();

        if (! $counter) {
            throw new \RuntimeException("Unknown number counter [{$key}].");
        }

        $current = $counter->current_value;
        $counter->current_value = max($current, $minimum ?? $current) + 1;
        $counter->save();

        return [
            'value' => $counter->current_value,
            'prefix' => (string) $counter->prefix,
        ];
    }
}
