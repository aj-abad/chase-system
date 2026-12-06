<?php

namespace App\Models\Concerns;

use Illuminate\Database\Eloquent\Builder;

/**
 * For the finance headers that derive `status` from posting markers rather
 * than carrying a doc_status_id (ar_ledgers, ar_payments, dispatch_clearings).
 *
 * A record is posted when it has EITHER marker. The port had keyed on
 * `posted_by_id` alone, which is wrong for the migrated rows: the legacy
 * POSTEDUSER on those did not resolve to a user (12,288 of 12,490 AR payments
 * carry a posted_at and no posted_by_id), so every one of them had been
 * reporting OPEN since the ETL. `posted_at` is the fact that posting happened;
 * `posted_by_id` is who did it, and may legitimately be unknown for history.
 *
 * Every post service sets both, and every unpost service clears both, so a
 * live record never has one without the other. The accessor and the list
 * scopes below read the same predicate on purpose — the two had drifted once.
 */
trait DerivesPostedStatus
{
    public function isPosted(): bool
    {
        return $this->posted_by_id !== null || $this->posted_at !== null;
    }

    /** Rows that have been posted, by either marker. */
    public function scopePosted(Builder $query): Builder
    {
        return $query->where(fn ($w) => $w->whereNotNull('posted_by_id')->orWhereNotNull('posted_at'));
    }

    /** Rows that have not been posted — neither marker set. */
    public function scopeUnposted(Builder $query): Builder
    {
        return $query->whereNull('posted_by_id')->whereNull('posted_at');
    }
}
