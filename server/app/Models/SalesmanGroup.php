<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class SalesmanGroup extends Model
{
    protected $guarded = [];

    public function salesmen()
    {
        return $this->hasMany(Salesman::class);
    }
}
