<?php

namespace App\Models;

use App\Models\Concerns\HasAuditTrail;
use App\Models\Concerns\HasDocStatus;
use App\Models\Concerns\HasDocumentNumber;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class PaymentRemittance extends Model
{
    use HasAuditTrail;
    use HasDocStatus;
    use HasDocumentNumber;
    use SoftDeletes;

    protected $guarded = [];

    protected function casts(): array
    {
        return [
            'pr_date' => 'date',
            'ref_date' => 'date',
            'arl_date' => 'date',
            'deposit_date' => 'date',
            'deposit_tag' => 'boolean',
            'posted_at' => 'datetime',
            'printed_at' => 'datetime',
        ];
    }

    public function salesman()
    {
        return $this->belongsTo(Salesman::class);
    }

    public function items()
    {
        return $this->hasMany(PaymentRemittanceItem::class);
    }

    public function cashDenominations()
    {
        return $this->hasMany(CashDenomination::class);
    }
}
