<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ValuePointItem extends Model
{
    protected $guarded = [];

    public function valuePoint()
    {
        return $this->belongsTo(ValuePoint::class);
    }
}
