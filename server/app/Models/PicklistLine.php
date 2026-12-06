<?php

namespace App\Models;

use App\Models\Concerns\HasAuditTrail;
use Illuminate\Database\Eloquent\Model;

class PicklistLine extends Model
{
    use HasAuditTrail;

    protected $guarded = [];

    protected $appends = ['items_count'];

    /**
     * Decimal casts — keep the dirty-check numeric so line edits don't write
     * phantom audit rows from string/number mismatches (see OrderSlipItem).
     */
    protected $casts = [
        'doc_amount' => 'decimal:2',
        'volume' => 'decimal:2',
        'weight' => 'decimal:2',
    ];

    public function picklist()
    {
        return $this->belongsTo(Picklist::class);
    }

    public function orderSlip()
    {
        return $this->belongsTo(OrderSlip::class);
    }

    public function getItemsCountAttribute(): int
    {
        return (int) ($this->orderSlip?->items_count ?? 0);
    }
}
