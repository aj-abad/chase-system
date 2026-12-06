<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** AP vendor invoice / bill — sourced from cn-db `acc.invoice`. */
class VendorInvoice extends Model
{
    protected $guarded = [];

    public function vendor()
    {
        return $this->belongsTo(Vendor::class);
    }

    public function voucher()
    {
        return $this->belongsTo(Voucher::class);
    }

    public function company()
    {
        return $this->belongsTo(AccountingCompany::class, 'company_id');
    }
}
