<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ItemHistory extends Model
{
    protected $guarded = [];

    protected $casts = [
        'transaction_date' => 'date',
        'doc_date' => 'date',
        'qty' => 'decimal:2',
        'conversion' => 'decimal:2',
        'begin_inventory' => 'decimal:2',
        'end_inventory' => 'decimal:2',
        'item_cost' => 'decimal:2',
        'item_price' => 'decimal:2',
        'amount' => 'decimal:2',
        'balance' => 'decimal:2',
        'cost' => 'decimal:2',
    ];

    public function item()
    {
        return $this->belongsTo(Item::class);
    }

    public function movementType()
    {
        return $this->belongsTo(MovementType::class);
    }
}
