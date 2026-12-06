<?php

namespace App\Models;

use App\Models\Concerns\DerivesPostedStatus;
use App\Models\Concerns\HasAuditTrail;
use App\Models\Concerns\HasDocStatus;
use App\Models\Concerns\HasDocumentNumber;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class ArLedger extends Model
{
    use DerivesPostedStatus;
    use HasAuditTrail;
    use HasDocStatus;
    use HasDocumentNumber;
    use SoftDeletes;

    protected $guarded = [];

    protected $appends = ['status'];

    protected function casts(): array
    {
        return [
            'arp_date' => 'date',
            'rs_tag' => 'boolean',
            'posted_at' => 'datetime',
            'cancelled_at' => 'datetime',
        ];
    }

    public function getStatusAttribute(): string
    {
        if ($this->cancelled_reason) {
            return 'CANCELLED';
        }

        if ($this->isPosted()) {
            return 'POSTED';
        }

        return 'OPEN';
    }

    public function items()
    {
        return $this->hasMany(ArLedgerItem::class);
    }

    public function payment()
    {
        return $this->hasOne(ArPayment::class, 'ar_ledger_id');
    }
}
