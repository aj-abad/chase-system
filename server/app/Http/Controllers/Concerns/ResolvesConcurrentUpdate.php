<?php

namespace App\Http\Controllers\Concerns;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;

/**
 * Optimistic-concurrency guard for document update() endpoints.
 *
 * Two users editing the same OPEN document both PUT a *partial* payload - only
 * the header fields they changed (see the client's useDocumentForm helper),
 * each carrying a `base_updated_at` snapshot and a `base` map of the values
 * their edits were made against. For every field the client is changing this
 * trait compares the server's CURRENT value against that `base`:
 *
 *   - all equal  -> the other writer (if any) touched DIFFERENT fields, so the
 *     edits auto-merge: return null and let update() apply this client's fields.
 *   - any differ -> a real same-field collision: return 409 with the field list
 *     so the client can surface it. No write happens.
 *
 * The comparison is value-based, NOT timestamp-based. `updated_at` is only
 * second-precision here, so two saves in the same second share a stamp; a
 * timestamp gate would silently miss that collision. Diffing the actual values
 * is the reliable, clock-independent signal for header conflicts.
 *
 * Line items are sent as a full set, not per-line, so they cannot be field-
 * merged: if the client sends `items` AND a line moved since `base_updated_at`,
 * the whole items block is flagged. That single check is timestamp-based and so
 * carries the sub-second caveat above - acceptable because a header-only edit by
 * the other writer never touches lines, and concurrent line edits are rare.
 * Disjoint header edits always merge silently.
 */
trait ResolvesConcurrentUpdate
{
    /**
     * @param  array<int, string>  $editableKeys  header columns the client may edit
     * @param  array<int, string>  $lineRelations  hasMany relations whose rows count as "items"
     * @return JsonResponse|null  a 409 response when there is a real conflict, else null
     */
    protected function detectUpdateConflicts(
        Request $request,
        Model $model,
        array $editableKeys,
        array $lineRelations = ['items'],
    ): ?JsonResponse {
        $base = $request->input('base_updated_at');

        // No snapshot sent (e.g. an older client) -> no guard, behave as before.
        if (! $base) {
            return null;
        }

        $baseAt = Carbon::parse($base);

        $conflicts = [];

        $serverArr = $model->toArray();
        $clientBase = (array) $request->input('base', []);

        foreach ($editableKeys as $key) {
            // Only fields the client is actually changing matter.
            if (! $request->has($key)) {
                continue;
            }

            $serverValue = $serverArr[$key] ?? null;
            $clientBaseValue = $clientBase[$key] ?? null;

            if (self::valuesDiffer($serverValue, $clientBaseValue)) {
                $conflicts[] = $key;
            }
        }

        // Full-set line replacement can't be field-merged - flag it if any line
        // moved since this client's snapshot.
        if ($request->has('items')) {
            foreach ($lineRelations as $relation) {
                if (! method_exists($model, $relation)) {
                    continue;
                }
                if ($model->{$relation}()->where('updated_at', '>', $baseAt)->exists()) {
                    $conflicts[] = 'items';
                    break;
                }
            }
        }

        if (empty($conflicts)) {
            return null;
        }

        return response()->json([
            'message' => 'This record was changed by another user while you were editing. '
                .'Conflicting field(s): '.implode(', ', $conflicts).'. '
                .'Your view has been refreshed - reapply your changes.',
            'conflicts' => $conflicts,
        ], 409);
    }

    /**
     * Format-tolerant inequality: numbers compare numerically, dates by instant,
     * everything else as null-normalized strings. Both sides originate from the
     * same serialization round-trip, so this only smooths over date/number
     * representation drift, not genuine value changes.
     */
    private static function valuesDiffer(mixed $server, mixed $base): bool
    {
        $server ??= '';
        $base ??= '';

        if (is_numeric($server) && is_numeric($base)) {
            return (float) $server !== (float) $base;
        }

        if (self::looksLikeDate($server) && self::looksLikeDate($base)) {
            return strtotime((string) $server) !== strtotime((string) $base);
        }

        return (string) $server !== (string) $base;
    }

    private static function looksLikeDate(mixed $value): bool
    {
        return is_string($value) && (bool) preg_match('/^\d{4}-\d{2}-\d{2}([T ]\d{2}:\d{2})?/', $value);
    }
}
