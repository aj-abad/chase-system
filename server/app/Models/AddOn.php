<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class AddOn extends Model
{
    protected $guarded = [];

    protected function casts(): array
    {
        return [
            'before_amount' => 'boolean',
            'before_vat' => 'boolean',
        ];
    }
}
