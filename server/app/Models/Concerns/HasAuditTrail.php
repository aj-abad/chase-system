<?php

namespace App\Models\Concerns;

use App\Models\AuditTrail;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Relations\MorphMany;
use Illuminate\Support\Facades\Auth;

/**
 * Opt-in audit trail logging for Eloquent models.
 *
 * Usage:
 *   class SalesInvoice extends Model {
 *       use HasAuditTrail;
 *
 *       // Optional: exclude noisy columns from audit logs
 *       protected static array $auditExclude = ['updated_at'];
 *
 *       // Optional: whitelist mode — only track these columns
 *       protected static array $auditIncludeOnly = [];
 *   }
 *
 * Disable temporarily (e.g. ETL):
 *   SalesInvoice::withoutAuditing(function () {
 *       // mass import...
 *   });
 *
 * Log custom domain actions (e.g. from post services):
 *   $model->logAuditAction('posted', [], ['posted_by' => $userId]);
 */
trait HasAuditTrail
{
    /**
     * Whether auditing is currently enabled for this model class.
     */
    protected static bool $auditingDisabled = false;

    /**
     * Boot the trait — register Eloquent event listeners.
     */
    public static function bootHasAuditTrail(): void
    {
        static::created(function ($model) {
            $model->recordAudit('created', [], $model->getAuditableAttributes());
        });

        static::updated(function ($model) {
            $dirty = $model->getDirty();
            $filtered = $model->filterAuditAttributes($dirty);

            // Skip if nothing meaningful changed (e.g. only updated_at)
            if (empty($filtered)) {
                return;
            }

            $oldValues = [];
            foreach ($filtered as $key => $newValue) {
                $oldValues[$key] = $model->getOriginal($key);
            }

            $model->recordAudit('updated', $oldValues, $filtered);
        });

        static::deleted(function ($model) {
            // For soft deletes, this fires on soft-delete
            $model->recordAudit('deleted', $model->getAuditableAttributes(), []);
        });

        // Register restored event for models using SoftDeletes
        if (method_exists(static::class, 'restoring')) {
            static::restored(function ($model) {
                $model->recordAudit('restored', [], $model->getAuditableAttributes());
            });
        }
    }

    /**
     * All audit trail records for this model.
     */
    public function auditTrails(): MorphMany
    {
        return $this->morphMany(AuditTrail::class, 'auditable');
    }

    /**
     * Get the timestamp of the most recent audit entry for a given action.
     *
     * Useful for time-window checks (e.g. 60-minute reprint window):
     *   $model->lastAuditedAt('printed')?->diffInMinutes(now()) <= 60
     *
     * Covered by the (auditable_type, auditable_id, action) compound index.
     */
    public function lastAuditedAt(string $action): ?Carbon
    {
        return $this->auditTrails()
            ->where('action', $action)
            ->latest()
            ->value('created_at');
    }

    /**
     * Log a custom domain action (e.g. 'posted', 'cancelled', 'printed').
     *
     * Call this from post services or controllers for business-domain events:
     *   $invoice->logAuditAction('posted', [], ['posted_by' => $userId]);
     */
    public function logAuditAction(string $action, array $oldValues = [], array $newValues = [], array $metadata = []): ?AuditTrail
    {
        if (static::$auditingDisabled) {
            return null;
        }

        return AuditTrail::create([
            'user_id' => Auth::id(),
            'auditable_type' => $this->getMorphClass(),
            'auditable_id' => $this->getKey(),
            'action' => $action,
            'old_values' => $oldValues ?: null,
            'new_values' => $newValues ?: null,
            'metadata' => $metadata ?: null,
            'created_at' => now(),
        ]);
    }

    /**
     * Execute a callback with auditing disabled for this model class.
     *
     * Useful for ETL imports, seeders, or bulk operations where
     * audit logging would be too noisy or slow.
     */
    public static function withoutAuditing(\Closure $callback): mixed
    {
        static::$auditingDisabled = true;

        try {
            return $callback();
        } finally {
            static::$auditingDisabled = false;
        }
    }

    /**
     * Check if auditing is currently enabled.
     */
    public static function isAuditingEnabled(): bool
    {
        return ! static::$auditingDisabled;
    }

    /**
     * Record an audit trail entry.
     */
    protected function recordAudit(string $action, array $oldValues, array $newValues): void
    {
        if (static::$auditingDisabled) {
            return;
        }

        AuditTrail::create([
            'user_id' => Auth::id(),
            'auditable_type' => $this->getMorphClass(),
            'auditable_id' => $this->getKey(),
            'action' => $action,
            'old_values' => $oldValues ?: null,
            'new_values' => $newValues ?: null,
            'metadata' => null,
            'created_at' => now(),
        ]);
    }

    /**
     * Get the model's attributes filtered for audit logging.
     */
    protected function getAuditableAttributes(): array
    {
        $attributes = $this->getAttributes();

        return $this->filterAuditAttributes($attributes);
    }

    /**
     * Filter attributes based on exclude/include-only lists.
     */
    protected function filterAuditAttributes(array $attributes): array
    {
        // Default exclusions — always skip these
        $defaultExclude = ['updated_at'];

        // Model-specific exclusions
        $exclude = array_merge(
            $defaultExclude,
            property_exists(static::class, 'auditExclude') ? static::$auditExclude : []
        );

        // Whitelist mode: if $auditIncludeOnly is set and non-empty, only track those
        if (property_exists(static::class, 'auditIncludeOnly') && ! empty(static::$auditIncludeOnly)) {
            $attributes = array_intersect_key($attributes, array_flip(static::$auditIncludeOnly));
        }

        // Remove excluded columns
        foreach ($exclude as $column) {
            unset($attributes[$column]);
        }

        return $attributes;
    }
}
