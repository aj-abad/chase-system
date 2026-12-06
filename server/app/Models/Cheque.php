<?php

namespace App\Models;

use App\Models\Concerns\HasAuditTrail;
use App\Models\Concerns\HasDocStatus;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Cheque extends Model
{
    use HasAuditTrail;
    use HasDocStatus;
    use SoftDeletes;

    protected $guarded = [];

    /**
     * Exclude transition-bookkeeping columns from the "updated" audit trail —
     * every state change (post/unpost/cancel/clear/...) records an explicit
     * logAuditAction(), so auditing these too would double each transition.
     */
    protected static array $auditExclude = [
        'updated_at',
        'updated_by',
        'doc_status_id',
        'status',
        'posted_at',
        'posted_by_id',
        'applied_amount',
        'cancelled_reason',
    ];

    protected function casts(): array
    {
        return [
            'cheque_date' => 'date',
            'maturity_date' => 'date',
            'received_date' => 'date',
            'deposited_date' => 'date',
            'cleared_date' => 'date',
            'bounced_date' => 'date',
            'posted_at' => 'datetime',
            'amount' => 'decimal:2',
            'applied_amount' => 'decimal:2',
            'ar_applied' => 'boolean',
        ];
    }

    /**
     * A cheque is matured (clearing-eligible) when it has no maturity date
     * (current-dated) or that date has arrived. Maturity is a computed gate,
     * never a stored status — see Decision 3 in the module plan.
     */
    public function isMatured(): bool
    {
        return $this->maturity_date === null
            || $this->maturity_date->lte(now()->startOfDay());
    }

    /** Uncleared postdated cheques — the live PDC exposure (drives maturity views). */
    public function scopePendingPdc($query)
    {
        return $query->where('cheque_type', 'POSTDATED')
            ->whereIn('status', ['ON_HAND', 'DEPOSITED']);
    }

    public function customer(): BelongsTo
    {
        return $this->belongsTo(Customer::class);
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function applications(): HasMany
    {
        return $this->hasMany(ChequeApplication::class);
    }

    /** Parent AR line for migrated cheques (null for new/manual entries). */
    public function arPaymentItem(): BelongsTo
    {
        return $this->belongsTo(ArPaymentItem::class);
    }

    /** The cheque that replaced this one after a bounce (self-reference). */
    public function replacementCheque(): BelongsTo
    {
        return $this->belongsTo(Cheque::class, 'replacement_cheque_id');
    }
}
