<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class PaymentRemittanceItem extends Model
{
    protected $guarded = [];

    protected function casts(): array
    {
        return [
            'check_date' => 'date:Y-m-d',
            'deposit_tag' => 'boolean',
            'payment_tag' => 'boolean',
            'process_tag' => 'boolean',
        ];
    }

    public function paymentRemittance()
    {
        return $this->belongsTo(PaymentRemittance::class);
    }
}
