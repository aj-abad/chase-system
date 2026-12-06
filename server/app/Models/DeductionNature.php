<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * Voucher deduction nature lookup — sourced from cn-db `acc.nature`.
 *
 * Codes: BO, CM, GS, AA, PPD, RO, RET, CWO DISC, FREIGHT, SD, OVP, UDP, ADJ,
 * OUTRIGHT. Legacy ids are preserved as the primary key.
 */
class DeductionNature extends Model
{
    public $incrementing = false;

    protected $guarded = [];

    public function deductions()
    {
        return $this->hasMany(VoucherDeduction::class, 'nature_id');
    }

    public function adjustments()
    {
        return $this->hasMany(VoucherAdjustment::class, 'nature_id');
    }
}
