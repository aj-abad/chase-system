<?php

namespace App\Models;

use App\Models\Concerns\HasDocumentNumber;
use Illuminate\Database\Eloquent\Model;

/** GL journal header — sourced from cn-db `acc.journal`. */
class Journal extends Model
{
    use HasDocumentNumber;

    protected $guarded = [];

    public function lines()
    {
        return $this->hasMany(JournalLine::class);
    }

    /** Set on app-generated journals (VoucherPostService); null on migrated rows. */
    public function voucher()
    {
        return $this->belongsTo(Voucher::class);
    }
}
