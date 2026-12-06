<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Salesman extends Model
{
    protected $guarded = [];

    protected $table = 'salesmen';

    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
        ];
    }

    public function salesmanGroup()
    {
        return $this->belongsTo(SalesmanGroup::class);
    }

    public function customers()
    {
        return $this->hasMany(Customer::class);
    }
}
