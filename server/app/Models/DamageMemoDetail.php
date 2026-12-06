<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class DamageMemoDetail extends Model
{
    protected $guarded = [];

    protected $casts = [
        'scanned_at' => 'datetime',
    ];

    public function damageMemo()
    {
        return $this->belongsTo(DamageMemo::class);
    }

    public function item()
    {
        return $this->belongsTo(Item::class);
    }
}
