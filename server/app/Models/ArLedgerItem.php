<?php

namespace App\Models;

use App\Models\Concerns\HasPayStatus;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class ArLedgerItem extends Model
{
    use HasPayStatus;
    use SoftDeletes;

    protected $guarded = [];

    protected function casts(): array
    {
        return [
            'doc_date' => 'date',
            'si_date' => 'date',
            'pay_ref_date' => 'date',
            'ar_date' => 'date',
        ];
    }

    public function arLedger()
    {
        return $this->belongsTo(ArLedger::class);
    }

    public function salesInvoice()
    {
        return $this->belongsTo(SalesInvoice::class);
    }
}
