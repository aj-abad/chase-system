<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** Accounting company — sourced from cn-db `acc.company`. */
class AccountingCompany extends Model
{
    protected $table = 'acc_companies';

    protected $guarded = [];

    public function vendorInvoices()
    {
        return $this->hasMany(VendorInvoice::class, 'company_id');
    }
}
