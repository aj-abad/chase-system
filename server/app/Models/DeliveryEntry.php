<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** Goods-receipt entry — sourced from cn-db `acc.delivery_entry`. */
class DeliveryEntry extends Model
{
    protected $guarded = [];

    public function vendor()
    {
        return $this->belongsTo(Vendor::class);
    }

    public function infos()
    {
        return $this->hasMany(DeliveryInfo::class);
    }
}
