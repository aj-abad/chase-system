<?php

namespace App\Models;

use App\Models\Concerns\HasDocStatus;
use App\Models\Concerns\HasPayStatus;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class SalesInvoiceArchive extends Model
{
    use HasDocStatus;
    use HasPayStatus;
    use SoftDeletes;

    protected $guarded = [];

    protected $casts = [
        'doc_date' => 'date',
        'si_date' => 'date',
        'del_date' => 'date',
        'os_date' => 'date',
        'cr_date' => 'date',
        'ref_date' => 'date',
        'due_date' => 'date',
        'pay_ref_date' => 'date',
        'posted_at' => 'datetime',
        'printed_at' => 'datetime',
        'ar_at' => 'datetime',
        'gross_amount' => 'decimal:2',
        'pdisc_1' => 'decimal:2',
        'pdisc_2' => 'decimal:2',
        'pdisc_3' => 'decimal:2',
        'pdisc_4' => 'decimal:2',
        'pdisc_5' => 'decimal:2',
        'additional_disc' => 'decimal:2',
        'item_amount' => 'decimal:2',
        'si_amount' => 'decimal:2',
        'si_vat' => 'decimal:2',
        'si_qty' => 'decimal:2',
        'si_cost' => 'decimal:2',
        'pay_amount' => 'decimal:2',
        'balance' => 'decimal:2',
        'ret_amount' => 'decimal:2',
        'dep_amount' => 'decimal:2',
        'ret_cost' => 'decimal:2',
        'disc_amount' => 'decimal:2',
        'item_disc_amount' => 'decimal:2',
        'pay_type_amount' => 'decimal:2',
        'volume' => 'decimal:2',
        'weight' => 'decimal:2',
        'com_self' => 'boolean',
    ];

    public function customer()
    {
        return $this->belongsTo(Customer::class);
    }
}
