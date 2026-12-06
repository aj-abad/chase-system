<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Department extends Model
{
    protected $guarded = [];

    public function classifications()
    {
        return $this->hasMany(Classification::class);
    }

    public function items()
    {
        return $this->hasMany(Item::class);
    }
}
