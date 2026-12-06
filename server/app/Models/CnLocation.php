<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** cn-db AR location — sourced from `ar.location`. */
class CnLocation extends Model
{
    protected $guarded = [];

    public function customers()
    {
        return $this->hasMany(CnCustomer::class);
    }
}
