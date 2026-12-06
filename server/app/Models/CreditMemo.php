<?php

namespace App\Models;

use App\Models\Concerns\HasAuditTrail;
use App\Models\Concerns\HasDocStatus;
use App\Models\Concerns\HasDocumentNumber;
use App\Models\Concerns\HasPayStatus;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class CreditMemo extends Model
{
    use HasAuditTrail;
    use HasDocStatus;
    use HasDocumentNumber;
    use HasPayStatus;
    use SoftDeletes;

    protected $guarded = [];

    /**
     * Only audit meaningful state changes. Status transitions
     * (post/unpost/cancel) set these via update() AND record an explicit
     * logAuditAction(...); the totals are server-recalculated, never a
     * meaningful user edit.
     */
    protected static array $auditExclude = [
        'updated_at',
        'updated_by',
        'doc_status_id',
        'pay_status_id',
        'cancelled_reason',
        'gross_amount',
        'item_amount',
        'discount_amount',
        'cm_amount',
        'cm_vat',
        'cm_qty',
    ];

    public function customer()
    {
        return $this->belongsTo(Customer::class);
    }

    public function salesman()
    {
        return $this->belongsTo(Salesman::class);
    }

    public function creator()
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function items()
    {
        return $this->hasMany(CreditMemoItem::class);
    }

    public function pickupAuthority()
    {
        return $this->belongsTo(PickupAuthority::class);
    }
}
