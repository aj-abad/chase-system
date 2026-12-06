<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** GL journal line — sourced from cn-db `acc.journal_many`. */
class JournalLine extends Model
{
    protected $guarded = [];

    public function journal()
    {
        return $this->belongsTo(Journal::class);
    }

    public function chartAccount()
    {
        return $this->belongsTo(ChartAccount::class, 'account_code', 'account_code');
    }
}
