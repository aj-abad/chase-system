<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class StockReceivingBatch extends Model
{
    protected $guarded = [];

    public function stockReceiving()
    {
        return $this->belongsTo(StockReceiving::class);
    }

    public function item()
    {
        return $this->belongsTo(Item::class);
    }
}
