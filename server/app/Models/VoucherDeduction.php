<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

/**
 * Voucher deduction line — sourced from cn-db `acc.vouch_deduct`.
 *
 * "Return upon delivery" (RUD) is recorded here as free text in `remarks`
 * (classified under the CM nature), not as a dedicated field — see scopeRud().
 */
class VoucherDeduction extends Model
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

    /**
     * Deductions whose remark mentions a return-upon-delivery (RUD).
     */
    public function scopeRud(Builder $query): Builder
    {
        return $query->where('remarks', 'ilike', '%RUD%');
    }
}
