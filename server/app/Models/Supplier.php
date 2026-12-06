<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Supplier extends Model
{
    protected $guarded = [];

    public function items()
    {
        return $this->hasMany(Item::class);
    }

    /** AP vendors mapped to this supplier via the self-service crosswalk. */
    public function vendors()
    {
        return $this->hasMany(Vendor::class);
    }
}
