<?php

namespace App\Http\Controllers\Concerns;

use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Diff/upsert a hasMany line collection against an incoming payload instead of
 * delete-and-reinsert, so the audit trail reflects real per-line changes and
 * stable line ids survive an edit.
 *
 * Match tiers (scoped to the parent): (1) client-supplied row id, (2) a natural
 * key, (3) FIFO fallback for rows that share a natural key. Unmatched existing
 * rows are deleted; unmatched incoming rows are created.
 */
trait DiffsLineItems
{
    /**
     * @param  HasMany  $relation  the parent's line relation (e.g. $voucher->accounts())
     * @param  array<int, array<string, mixed>>  $rows  attributes to persist, in order
     * @param  array<int, int|null>  $clientIds  client-sent id per row (parallel to $rows)
     * @param  callable(array<string, mixed>): string  $naturalKey  builds a match key from a row
     */
    protected function upsertLines(HasMany $relation, array $rows, array $clientIds, callable $naturalKey): void
    {
        $existing = $relation->get()->keyBy('id');

        $byNaturalKey = [];
        foreach ($existing as $line) {
            $byNaturalKey[$naturalKey($line->getAttributes())][] = $line->id;
        }

        $consumed = [];
        foreach ($rows as $index => $attrs) {
            $clientId = $clientIds[$index] ?? null;
            $matchedId = null;

            if ($clientId !== null && $existing->has($clientId) && ! isset($consumed[$clientId])) {
                $matchedId = $clientId;
            } else {
                $key = $naturalKey($attrs);
                while (! empty($byNaturalKey[$key])) {
                    $candidate = array_shift($byNaturalKey[$key]);
                    if (! isset($consumed[$candidate])) {
                        $matchedId = $candidate;
                        break;
                    }
                }
            }

            if ($matchedId !== null) {
                $existing[$matchedId]->update($attrs);
                $consumed[$matchedId] = true;
            } else {
                $relation->create($attrs);
            }
        }

        foreach ($existing as $existingId => $line) {
            if (! isset($consumed[$existingId])) {
                $line->delete();
            }
        }
    }
}
