<?php

namespace App\Models\Concerns;

use App\Models\PayStatus;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Mixin for header models that have a `pay_status_id` FK to `pay_statuses`.
 *
 * Adds:
 *   - `payStatus()` BelongsTo relation
 *   - `pay_status_name` virtual attribute (auto-appended to JSON)
 *   - `withPayStatus($name)` and `withPayStatuses(array $names)` query scopes
 *   - `orderByPayStatusWorkflow($direction)` for sorting by display_order
 *
 * Usage:
 *   class SalesInvoice extends Model {
 *       use HasPayStatus;
 *   }
 *
 *   if ($si->pay_status_name === 'PAID') { ... }
 *   SalesInvoice::withPayStatuses(['UNPAID', 'PAID'])->get();
 *
 * To set a status by name on a model instance:
 *   $si->pay_status_id = PayStatus::idFor('PAID');
 *
 * The PayStatus lookup table is cached in-process — `idFor()` and the
 * accessor below do not hit the DB on the hot path.
 */
trait HasPayStatus
{
    /**
     * Boot hook: append `pay_status_name` to every model instance's JSON.
     */
    public function initializeHasPayStatus(): void
    {
        $this->appends = array_merge($this->appends ?? [], ['pay_status_name']);
    }

    public function payStatus(): BelongsTo
    {
        return $this->belongsTo(PayStatus::class);
    }

    /**
     * Read-only virtual attribute returning the status name string.
     */
    protected function payStatusName(): Attribute
    {
        return Attribute::make(
            get: fn () => PayStatus::nameFor($this->pay_status_id),
        )->shouldCache();
    }

    /**
     * Filter to a single pay status by name.
     */
    public function scopeWithPayStatus(Builder $query, string $name): Builder
    {
        return $query->where('pay_status_id', PayStatus::idFor($name));
    }

    /**
     * Filter to any of several pay statuses.
     */
    public function scopeWithPayStatuses(Builder $query, array $names): Builder
    {
        $ids = array_filter(array_map(fn ($n) => PayStatus::idFor($n), $names));

        return $query->whereIn('pay_status_id', $ids);
    }

    /**
     * Sort by pay_status workflow order (display_order on pay_statuses).
     */
    public function scopeOrderByPayStatusWorkflow(Builder $query, string $direction = 'asc'): Builder
    {
        $table = $query->getModel()->getTable();

        return $query
            ->leftJoin('pay_statuses', "$table.pay_status_id", '=', 'pay_statuses.id')
            ->orderBy('pay_statuses.display_order', $direction)
            ->select("$table.*");
    }
}
