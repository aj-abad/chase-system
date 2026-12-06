<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class CostHistory extends Model
{
    protected $guarded = [];

    protected $casts = [
        'change_date' => 'date',
        'legacy_updated_at' => 'datetime',
        'supplier_cost' => 'decimal:2',
        'disc_1' => 'decimal:2',
        'disc_2' => 'decimal:2',
        'disc_3' => 'decimal:2',
        'disc_4' => 'decimal:2',
        'disc_5' => 'decimal:2',
        'disc_amount' => 'decimal:2',
        'add_1' => 'decimal:2',
        'add_2' => 'decimal:2',
        'add_3' => 'decimal:2',
        'add_4' => 'decimal:2',
        'add_5' => 'decimal:2',
        'add_amount' => 'decimal:2',
        'cost_add' => 'decimal:2',
        'cost_disc' => 'decimal:2',
        'vatable' => 'decimal:2',
        'vat' => 'decimal:2',
        'cost_net' => 'decimal:2',
        'unit_cost_net' => 'decimal:2',
        'old_cost' => 'decimal:2',
        'new_cost' => 'decimal:2',
        'sel_price_1' => 'decimal:2',
        'sel_price_2' => 'decimal:2',
        'sel_price_3' => 'decimal:2',
        'sel_price_4' => 'decimal:2',
        'sel_price_5' => 'decimal:2',
        'sel_price_6' => 'decimal:2',
        'sel_price_7' => 'decimal:2',
        'sel_price_8' => 'decimal:2',
        'sel_price_9' => 'decimal:2',
        'sel_price_10' => 'decimal:2',
        'markup_1' => 'decimal:2',
        'markup_2' => 'decimal:2',
        'markup_3' => 'decimal:2',
        'markup_4' => 'decimal:2',
        'markup_5' => 'decimal:2',
        'markup_6' => 'decimal:2',
        'markup_7' => 'decimal:2',
        'markup_8' => 'decimal:2',
        'markup_9' => 'decimal:2',
        'markup_10' => 'decimal:2',
    ];

    public function item()
    {
        return $this->belongsTo(Item::class);
    }
}
