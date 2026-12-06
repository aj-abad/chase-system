<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * Voucher account / journal line — sourced from cn-db `acc.vouch_account`.
 */
class VoucherAccount extends Model
{
    protected $guarded = [];

    public function voucher()
    {
        return $this->belongsTo(Voucher::class);
    }

    public function chartAccount()
    {
        return $this->belongsTo(ChartAccount::class, 'account_code', 'account_code');
    }
}
