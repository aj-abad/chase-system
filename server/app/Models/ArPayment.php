<?php

namespace App\Models;

use App\Models\Concerns\DerivesPostedStatus;
use App\Models\Concerns\HasAuditTrail;
use App\Models\Concerns\HasDocumentNumber;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class ArPayment extends Model
{
    use DerivesPostedStatus;
    use HasAuditTrail;
    use HasDocumentNumber;
    use SoftDeletes;

    protected $guarded = [];

    protected $appends = ['status'];

    /**
     * Statuses at which the collection is still the collector's to change.
     * VERIFIED is included deliberately: a verified payment is still unposted,
     * and correcting it is allowed — doing so voids the verification.
     */
    public const EDITABLE_STATUSES = ['OPEN', 'VERIFIED'];

    protected function casts(): array
    {
        return [
            'doc_date' => 'date',
            'delivery_date' => 'date',
            'posted_at' => 'datetime',
            'cancelled_at' => 'datetime',
            'verified_at' => 'datetime',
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

        // Legacy's Verify Payment gate (ARP001 / VERIFYMULTI) sits between
        // capture and posting: a second person checks the batch, and only a
        // verified collection can post.
        if ($this->verified_at) {
            return 'VERIFIED';
        }

        return 'OPEN';
    }

    public function verifier()
    {
        return $this->belongsTo(User::class, 'verified_by_id');
    }

    public function items()
    {
        return $this->hasMany(ArPaymentItem::class);
    }

    public function arLedger()
    {
        return $this->belongsTo(ArLedger::class);
    }

    public function remittance()
    {
        return $this->belongsTo(PaymentRemittance::class, 'remittance_id');
    }
}
