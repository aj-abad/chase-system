<?php

namespace App\Models;

use App\Models\Concerns\HasAuditTrail;
use App\Models\Concerns\HasDocStatus;
use App\Models\Concerns\HasDocumentNumber;
use App\Models\Concerns\HasPayStatus;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class PurchaseOrder extends Model
{
    use HasAuditTrail;
    use HasDocStatus;
    use HasDocumentNumber;
    use HasPayStatus;
    use SoftDeletes;

    protected $guarded = [];

    /** State-transition + server-recalculated columns excluded from audit noise. */
    protected static array $auditExclude = [
        'updated_at', 'updated_by',
        'doc_status_id', 'pay_status_id',
        'posted_at', 'printed_at', 'posted_by_id', 'printed_by_id',
        'po_amount', 'po_vat', 'po_qty', 'item_amount', 'item_add_amount',
        'rr_no', 'rr_date', 'rr_amount', 'rr_qty',
    ];

    protected function casts(): array
    {
        return [
            'doc_date' => 'date',
            'delivery_date' => 'date',
            'cancel_date' => 'date',
            'posted_at' => 'datetime',
            'printed_at' => 'datetime',
        ];
    }

    public function items()
    {
        return $this->hasMany(PurchaseOrderItem::class);
    }

    public function supplier()
    {
        return $this->belongsTo(Supplier::class);
    }

    public function creator()
    {
        return $this->belongsTo(User::class, 'created_by');
    }
}
