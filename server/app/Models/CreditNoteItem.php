<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * Credit note line — sourced from cn-db `ar.credit_detail`.
 */
class CreditNoteItem extends Model
{
    protected $guarded = [];

    public function creditNote()
    {
        return $this->belongsTo(CreditNote::class);
    }
}
