<?php

namespace App\Models\Concerns;

use App\Models\DocStatus;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Mixin for header models that have a `doc_status_id` FK to `doc_statuses`.
 *
 * Adds:
 *   - `docStatus()` BelongsTo relation
 *   - `doc_status_name` virtual attribute (read-only string)
 *   - `withStatus($name)` and `withStatuses(array $names)` query scopes
 *
 * Usage:
 *   class OrderSlip extends Model {
 *       use HasDocStatus;
 *   }
 *
 *   if ($os->doc_status_name !== 'OPEN') { ... }
 *   OrderSlip::withStatuses(['OPEN', 'PRINTED'])->get();
 *
 * To set a status by name on a model instance:
 *   $os->doc_status_id = DocStatus::idFor('POSTED');
 *
 * The DocStatus lookup table is cached in-process — `idFor()` and the
 * accessor below do not hit the DB on the hot path.
 */
trait HasDocStatus
{
    /**
     * Boot hook: append `doc_status_name` to every model instance's JSON
     * representation so the frontend can render the status string without
     * needing to eager-load the relation.
     */
    public function initializeHasDocStatus(): void
    {
        $this->appends = array_merge($this->appends ?? [], ['doc_status_name']);
    }

    public function docStatus(): BelongsTo
    {
        return $this->belongsTo(DocStatus::class);
    }

    /**
     * Read-only virtual attribute returning the status name string.
     */
    protected function docStatusName(): Attribute
    {
        return Attribute::make(
            get: fn () => DocStatus::nameFor($this->doc_status_id),
        )->shouldCache();
    }

    /**
     * Filter to a single status by name. Unknown names produce no rows.
     */
    public function scopeWithStatus(Builder $query, string $name): Builder
    {
        return $query->where('doc_status_id', DocStatus::idFor($name));
    }

    /**
     * Filter to any of several statuses. Unknown names are silently dropped.
     */
    public function scopeWithStatuses(Builder $query, array $names): Builder
    {
        $ids = array_filter(array_map(fn ($n) => DocStatus::idFor($n), $names));

        return $query->whereIn('doc_status_id', $ids);
    }

    /**
     * Sort by doc_status workflow order (display_order on doc_statuses).
     *
     * Plain `orderBy('doc_status_id')` would sort by the FK's insertion id,
     * which is meaningless for UI. This joins doc_statuses and sorts by
     * the display_order column so OPEN < SCANNING < ... < CANCELLED.
     */
    public function scopeOrderByDocStatusWorkflow(Builder $query, string $direction = 'asc'): Builder
    {
        $table = $query->getModel()->getTable();

        return $query
            ->leftJoin('doc_statuses', "$table.doc_status_id", '=', 'doc_statuses.id')
            ->orderBy('doc_statuses.display_order', $direction)
            ->select("$table.*");
    }
}
