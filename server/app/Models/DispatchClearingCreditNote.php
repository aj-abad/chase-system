<?php

namespace App\Models;

use App\Models\Concerns\HasAuditTrail;
use Illuminate\Database\Eloquent\Model;

/** A credit note applied to one invoice on a dispatch clearing. */
class DispatchClearingCreditNote extends Model
{
    use HasAuditTrail;

    protected $guarded = [];

    protected $casts = [
        'amount' => 'decimal:2',
    ];

    public function line()
    {
        return $this->belongsTo(DispatchClearingItem::class, 'dispatch_clearing_item_id');
    }

    public function creditNote()
    {
        return $this->belongsTo(CreditNote::class);
    }
}
