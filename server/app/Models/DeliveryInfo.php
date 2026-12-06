<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** Per-delivery invoice info — sourced from cn-db `acc.delivery_info`. */
class DeliveryInfo extends Model
{
    protected $guarded = [];

    public function entry()
    {
        return $this->belongsTo(DeliveryEntry::class, 'delivery_entry_id');
    }

    public function vendor()
    {
        return $this->belongsTo(Vendor::class);
    }

    public function company()
    {
        return $this->belongsTo(AccountingCompany::class, 'company_id');
    }
}
