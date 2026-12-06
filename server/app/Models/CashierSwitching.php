<?php

namespace App\Models;

use App\Models\Concerns\HasAuditTrail;
use App\Models\Concerns\HasDocStatus;
use App\Models\Concerns\HasDocumentNumber;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class CashierSwitching extends Model
{
    use HasAuditTrail;
    use HasDocStatus;
    use HasDocumentNumber;
    use SoftDeletes;

    protected $guarded = [];

    /**
     * Audit only real intent changes. Every state transition
     * (post/unpost/cancel) sets these columns via update() AND records an
     * explicit logAuditAction(), so excluding them keeps the trail from
     * doubling each transition with a noisy "updated" row.
     */
    protected static array $auditExclude = [
        'updated_at',
        'updated_by',
        'doc_status_id',
        'posted_at',
        'posted_by_id',
        'printed_at',
        'printed_by_id',
        'cancelled_reason',
    ];

    protected function casts(): array
    {
        return [
            'doc_date' => 'date',
            'withdrawn_check_date' => 'date',
            'replacement_check_date' => 'date',
            'deposit_date' => 'date',
            'posted_at' => 'datetime',
            'printed_at' => 'datetime',
            'withdrawn_amount' => 'decimal:2',
            'replacement_amount' => 'decimal:2',
        ];
    }

    public function customer()
    {
        return $this->belongsTo(Customer::class);
    }

    public function creator()
    {
        return $this->belongsTo(User::class, 'created_by');
    }
}
