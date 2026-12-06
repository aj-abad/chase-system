<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class CustomerValueCard extends Model
{
    protected $guarded = [];

    protected $casts = [
        'enrolled_at' => 'date',
        'expires_at' => 'date',
    ];

    public function customer()
    {
        return $this->belongsTo(Customer::class);
    }

    public function valuePoints()
    {
        return $this->hasMany(ValuePoint::class);
    }
}
