<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** Credit-note trade program — sourced from cn-db `ar.program`. */
class Program extends Model
{
    protected $guarded = [];

    public function site()
    {
        return $this->belongsTo(Site::class, 'site_code', 'site_code');
    }

    public function creditNotes()
    {
        return $this->hasMany(CreditNote::class, 'program_code', 'program_code');
    }
}
