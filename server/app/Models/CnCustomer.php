<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * cn-db AR customer master — sourced from `ar.customer`. Standalone master;
 * crosswalk to the RMS `customers` table is deferred.
 */
class CnCustomer extends Model
{
    protected $guarded = [];

    public function location()
    {
        return $this->belongsTo(CnLocation::class, 'cn_location_id');
    }

    public function creditNotes()
    {
        return $this->hasMany(CreditNote::class, 'customer_code', 'legacy_code');
    }
}
