<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ArPaymentItem extends Model
{
    protected $guarded = [];

    public function arPayment()
    {
        return $this->belongsTo(ArPayment::class);
    }

    public function salesInvoice()
    {
        return $this->belongsTo(SalesInvoice::class);
    }

    /** Cheques migrated from this AR line into the cheque register. */
    public function cheques()
    {
        return $this->hasMany(Cheque::class);
    }

    /** Cheque assignments made on this line (legacy ARPCHK). */
    public function chequeApplications()
    {
        return $this->hasMany(ChequeApplication::class);
    }
}
