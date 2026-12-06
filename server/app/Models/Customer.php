<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Customer extends Model
{
    protected $guarded = [];

    protected function casts(): array
    {
        return [
            'senior' => 'boolean',
            'points_enabled' => 'boolean',
            'credit_enabled' => 'boolean',
            'wholesale' => 'boolean',
            'discount_enabled' => 'boolean',
            'due_date' => 'date',
        ];
    }

    public function salesman()
    {
        return $this->belongsTo(Salesman::class);
    }

    public function customerGroup()
    {
        return $this->belongsTo(CustomerGroup::class);
    }

    public function customerType()
    {
        return $this->belongsTo(CustomerType::class);
    }

    public function route()
    {
        return $this->belongsTo(Route::class);
    }

    public function valueCard()
    {
        return $this->hasOne(CustomerValueCard::class);
    }

    public function discounts()
    {
        return $this->hasMany(CustomerDiscount::class);
    }
}
