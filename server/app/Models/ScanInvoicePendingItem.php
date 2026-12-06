<?php

namespace App\Models;

use App\Models\Concerns\HasDocStatus;
use App\Models\Concerns\HasPayStatus;
use Illuminate\Database\Eloquent\Model;

class ScanInvoicePendingItem extends Model
{
    use HasDocStatus;
    use HasPayStatus;

    protected $guarded = [];

    protected $casts = [
        'os_date' => 'date',
        'del_date' => 'date',
        'si_date' => 'date',
        'ref_date' => 'date',
        'due_date' => 'date',
        'legacy_created_at' => 'datetime',
        'volume' => 'decimal:2',
        'weight' => 'decimal:2',
        'doc_amount' => 'decimal:2',
        'gross_amount' => 'decimal:2',
        'pdisc_1' => 'decimal:2',
        'pdisc_2' => 'decimal:2',
        'pdisc_3' => 'decimal:2',
        'pdisc_4' => 'decimal:2',
        'pdisc_5' => 'decimal:2',
        'additional_disc' => 'decimal:2',
        'item_amount' => 'decimal:2',
        'os_amount' => 'decimal:2',
        'os_vat' => 'decimal:2',
        'os_qty' => 'decimal:2',
        'os_cost' => 'decimal:2',
        'pay_amount' => 'decimal:2',
        'balance' => 'decimal:2',
        'ret_amount' => 'decimal:2',
        'ret_cost' => 'decimal:2',
        'disc_amount' => 'decimal:2',
        'item_disc_amount' => 'decimal:2',
    ];

    public function customer()
    {
        return $this->belongsTo(Customer::class);
    }

    public function createdBy()
    {
        return $this->belongsTo(User::class, 'created_by');
    }
}
