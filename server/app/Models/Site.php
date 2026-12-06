<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** Credit-note site / branch series — sourced from cn-db `ar.site`. */
class Site extends Model
{
    protected $guarded = [];

    public function programs()
    {
        return $this->hasMany(Program::class, 'site_code', 'site_code');
    }

    public function creditNotes()
    {
        return $this->hasMany(CreditNote::class, 'site_code', 'site_code');
    }
}
