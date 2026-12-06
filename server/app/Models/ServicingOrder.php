<?php

namespace App\Models;

use App\Models\Concerns\HasAuditTrail;
use App\Models\Concerns\HasDocStatus;
use App\Models\Concerns\HasDocumentNumber;
use App\Models\Concerns\HasPayStatus;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * Supplier servicing (consignment-sale + commission) document.
 *
 * Two ETL sources land in this table, distinguished by `source`:
 *
 *   - 'formal' — TDMS1/TDMS2 origin. Full data; enters lifecycle at LOADING.
 *   - 'scan'   — TSIX1 (TSIXTYPE='B') origin with TSIX2OS lines. Pre-sale
 *                staging; enters lifecycle at SCAN_STAGED. Customer, prices,
 *                and per-line service charge are filled in by the
 *                `/api/servicing-orders/{id}/complete` endpoint before the
 *                row can be released.
 *
 * Lifecycle:
 *   SCAN_STAGED → COMPLETING → LOADING → RELEASED → POSTED   (scan source)
 *                                LOADING → RELEASED → POSTED   (formal source)
 *                                                ↘ CANCELLED
 *
 * Spec: docs/order-to-cash/10-supplier-servicing.md
 */
class ServicingOrder extends Model
{
    use HasAuditTrail;
    use HasDocStatus;
    use HasDocumentNumber;
    use HasPayStatus;
    use SoftDeletes;

    protected $guarded = [];

    /** Recalculated totals — exclude from audit trail to avoid noisy diffs. */
    protected static array $auditExclude = [
        'updated_at',
        'gross_amount',
        'item_amount',
        'dm_amount',
        'dm_vat',
        'dm_qty',
        'dm_cost',
        'discount_amount',
        'item_discount_amount',
    ];

    protected $casts = [
        'dm_date' => 'date',
        'rr_date' => 'date',
        'ref_date' => 'date',
        'scan_tag' => 'boolean',
        'posted_at' => 'datetime',
        'printed_at' => 'datetime',
        'completed_at' => 'datetime',
        'cancelled_at' => 'datetime',
    ];

    // ── Relations ──────────────────────────────────────────────────────────

    public function lines(): HasMany
    {
        return $this->hasMany(ServicingOrderLine::class);
    }

    public function customer(): BelongsTo
    {
        return $this->belongsTo(Customer::class);
    }

    public function supplier(): BelongsTo
    {
        return $this->belongsTo(Supplier::class);
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function updater(): BelongsTo
    {
        return $this->belongsTo(User::class, 'updated_by');
    }

    public function postedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'posted_by');
    }

    public function printedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'printed_by');
    }

    public function completedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'completed_by');
    }

    public function cancelledBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'cancelled_by');
    }

    // ── Scopes ─────────────────────────────────────────────────────────────

    /** Formal-source rows (TDMS-derived). */
    public function scopeFormal(Builder $query): Builder
    {
        return $query->where('source', 'formal');
    }

    /** Scan-source rows (TSIX-derived). */
    public function scopeScan(Builder $query): Builder
    {
        return $query->where('source', 'scan');
    }

    /** Scan-source rows still in SCAN_STAGED — awaiting /complete. */
    public function scopeNeedsCompletion(Builder $query): Builder
    {
        return $query->scan()->withStatus('SCAN_STAGED');
    }
}
