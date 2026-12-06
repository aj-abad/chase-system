<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * Voucher adjustment line — sourced from cn-db `acc.vouch_adjust`.
 */
class VoucherAdjustment extends Model
{
    protected $guarded = [];

    public function voucher()
    {
        return $this->belongsTo(Voucher::class);
    }

    public function nature()
    {
        return $this->belongsTo(DeductionNature::class, 'nature_id');
    }
}
