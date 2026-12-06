<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * Payee master — sourced from cn-db `acc.pay_to`. Includes registered vendors
 * (linked `vendor_id`) and ad-hoc individuals (e.g. freight-allowance payees).
 */
class Payee extends Model
{
    protected $guarded = [];

    public function vendor()
    {
        return $this->belongsTo(Vendor::class);
    }
}
