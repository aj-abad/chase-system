<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class SalesmanPhone extends Model
{
    protected $guarded = [];

    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
        ];
    }

    public function salesman()
    {
        return $this->belongsTo(Salesman::class);
    }
}
