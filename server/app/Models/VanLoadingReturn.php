<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class VanLoadingReturn extends Model
{
    protected $guarded = [];

    public function vanLoading()
    {
        return $this->belongsTo(VanLoading::class);
    }

    public function item()
    {
        return $this->belongsTo(Item::class);
    }
}
