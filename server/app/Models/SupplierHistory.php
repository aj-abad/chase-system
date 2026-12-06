<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class SupplierHistory extends Model
{
    protected $guarded = [];

    protected $casts = [
        'transaction_date' => 'date',
        'ref_date' => 'date',
        'doc_ref_date' => 'date',
        'posted_at' => 'datetime',
        'amount' => 'decimal:2',
        'amount_2' => 'decimal:2',
        'balance' => 'decimal:2',
    ];

    public function supplier()
    {
        return $this->belongsTo(Supplier::class);
    }
}
