<?php

namespace App\Models;

use App\Models\Concerns\HasAuditTrail;
use Illuminate\Database\Eloquent\Model;

class CustomerDiscount extends Model
{
    use HasAuditTrail;

    /** Legacy CUSTDISC "Discount Type" (DISCCODE): a rate, or a peso figure. */
    public const TYPE_PERCENT = 1;

    public const TYPE_AMOUNT = 2;

    protected $guarded = [];

    protected $casts = [
        'start_date' => 'date',
        'end_date' => 'date',
    ];

    public function customer()
    {
        return $this->belongsTo(Customer::class);
    }

    public function supplier()
    {
        return $this->belongsTo(Supplier::class);
    }
}
