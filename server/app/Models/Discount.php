<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Discount extends Model
{
    protected $guarded = [];

    protected function casts(): array
    {
        return [
            'before_amount' => 'boolean',
            'before_vat' => 'boolean',
            'taxable' => 'boolean',
        ];
    }
}
