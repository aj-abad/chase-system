<?php

namespace App\Models;

use App\Models\Concerns\HasDocStatus;
use App\Models\Concerns\HasPayStatus;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class ScanInvoiceReturn extends Model
{
    use HasDocStatus;
    use HasPayStatus;
    use SoftDeletes;

    protected $guarded = [];

    protected $casts = [
        'doc_date' => 'date',
        'cm_date' => 'date',
        'si_date' => 'date',
        'ref_date' => 'date',
        'due_date' => 'date',
        'posted_at' => 'datetime',
        'printed_at' => 'datetime',
        'si_amount' => 'decimal:2',
        'gross_amount' => 'decimal:2',
        'pdisc_1' => 'decimal:2',
        'pdisc_2' => 'decimal:2',
        'pdisc_3' => 'decimal:2',
        'pdisc_4' => 'decimal:2',
        'pdisc_5' => 'decimal:2',
        'additional_disc' => 'decimal:2',
        'item_amount' => 'decimal:2',
        'cm_amount' => 'decimal:2',
        'cm_vat' => 'decimal:2',
        'cm_qty' => 'decimal:2',
        'cm_cost' => 'decimal:2',
        'disc_amount' => 'decimal:2',
        'item_disc_amount' => 'decimal:2',
    ];

    public function items()
    {
        return $this->hasMany(ScanInvoiceReturnItem::class);
    }

    public function customer()
    {
        return $this->belongsTo(Customer::class);
    }
}
