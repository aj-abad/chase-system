<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** Credit-note principal / brand owner — sourced from cn-db `ar.principal`. */
class Principal extends Model
{
    protected $guarded = [];

    public function creditNotes()
    {
        return $this->hasMany(CreditNote::class, 'principal_code', 'principal_code');
    }
}
