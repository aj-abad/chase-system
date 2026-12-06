<?php

namespace App\Models;

use App\Models\Concerns\HasAuditTrail;
use App\Models\Concerns\HasDocStatus;
use App\Models\Concerns\HasDocumentNumber;
use App\Models\Concerns\HasPayStatus;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class StockReceiving extends Model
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
        'rr_amount', 'rr_vat', 'rr_qty', 'po_amount', 'pay_amount',
        'return_amount', 'item_amount', 'item_add_amount',
    ];

    protected function casts(): array
    {
        return [
            'rr_date' => 'date',
            'po_date' => 'date',
            'ref_date' => 'date',
            'posted_at' => 'datetime',
            'printed_at' => 'datetime',
            'scan_started_at' => 'datetime',
            'scan_completed_at' => 'datetime',
        ];
    }

    public function supplier()
    {
        return $this->belongsTo(Supplier::class);
    }

    public function items()
    {
        return $this->hasMany(StockReceivingItem::class);
    }

    public function batches()
    {
        return $this->hasMany(StockReceivingBatch::class);
    }

    public function creator()
    {
        return $this->belongsTo(User::class, 'created_by');
    }
}
