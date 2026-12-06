<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** Chart of accounts — sourced from cn-db `acc.chart`. */
class ChartAccount extends Model
{
    protected $guarded = [];

    public function voucherAccounts()
    {
        return $this->hasMany(VoucherAccount::class, 'account_code', 'account_code');
    }

    public function journalLines()
    {
        return $this->hasMany(JournalLine::class, 'account_code', 'account_code');
    }
}
