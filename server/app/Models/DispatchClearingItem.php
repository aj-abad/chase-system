<?php

namespace App\Models;

use App\Models\Concerns\HasAuditTrail;
use Illuminate\Database\Eloquent\Model;

class DispatchClearingItem extends Model
{
    use HasAuditTrail;

    protected $guarded = [];

    /** Recomputed reconciliation amounts — exclude from audit noise. */
    protected static array $auditExclude = [
        'updated_at',
        'gross_amount', 'cash_amount', 'cm_amount', 'check_amount',
        'cn_amount', 'unassigned_amount',
    ];

    protected $casts = [
        'gross_amount' => 'decimal:2',
        'cash_amount' => 'decimal:2',
        'cm_amount' => 'decimal:2',
        'check_amount' => 'decimal:2',
        'cn_amount' => 'decimal:2',
        'unassigned_amount' => 'decimal:2',
    ];

    public function dispatchClearing()
    {
        return $this->belongsTo(DispatchClearing::class);
    }

    /** The credit notes applied to this invoice — what cn_amount is made of. */
    public function creditNotes()
    {
        return $this->hasMany(DispatchClearingCreditNote::class, 'dispatch_clearing_item_id');
    }
}
