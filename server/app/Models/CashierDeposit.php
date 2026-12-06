<?php

namespace App\Models;

use App\Models\Concerns\HasAuditTrail;
use App\Models\Concerns\HasDocStatus;
use App\Models\Concerns\HasDocumentNumber;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class CashierDeposit extends Model
{
    use HasAuditTrail;
    use HasDocStatus;
    use HasDocumentNumber;
    use SoftDeletes;

    protected $guarded = [];

    protected function casts(): array
    {
        return [
            'deposit_date' => 'date',
            'posted_at' => 'datetime',
            'printed_at' => 'datetime',
            'amount' => 'decimal:2',
            'denom_coins' => 'decimal:2',
        ];
    }

    public function remittances()
    {
        return $this->hasMany(PaymentRemittance::class, 'deposit_doc_no');
    }

    /** Cheques banked on this deposit — the cheque-side equivalent of the RS tag. */
    public function cheques()
    {
        return $this->hasMany(Cheque::class);
    }
}
