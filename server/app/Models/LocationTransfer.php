<?php

namespace App\Models;

use App\Models\Concerns\HasAuditTrail;
use App\Models\Concerns\HasDocStatus;
use App\Models\Concerns\HasDocumentNumber;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class LocationTransfer extends Model
{
    use HasAuditTrail;
    use HasDocStatus;
    use HasDocumentNumber;
    use SoftDeletes;

    protected $guarded = [];

    /** State-transition + server-recalculated columns excluded from audit noise. */
    protected static array $auditExclude = [
        'updated_at', 'updated_by',
        'doc_status_id', 'posted_at', 'posted_by_id', 'printed_at', 'printed_by_id',
        'cancelled_reason',
        'doc_amount', 'doc_vat', 'doc_qty',
    ];

    protected $casts = [
        'doc_date' => 'date',
        'ref_date' => 'date',
        'posted_at' => 'datetime',
        'printed_at' => 'datetime',
        'doc_amount' => 'decimal:2',
        'doc_vat' => 'decimal:2',
        'doc_qty' => 'decimal:2',
    ];

    public function items()
    {
        return $this->hasMany(LocationTransferItem::class);
    }

    public function creator()
    {
        return $this->belongsTo(User::class, 'created_by');
    }
}
