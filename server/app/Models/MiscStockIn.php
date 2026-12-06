<?php

namespace App\Models;

use App\Models\Concerns\HasAuditTrail;
use App\Models\Concerns\HasDocStatus;
use App\Models\Concerns\HasDocumentNumber;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class MiscStockIn extends Model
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
        'sent_at', 'sent_by_id',
        'cancelled_reason',
        'doc_price', 'doc_price_vat', 'doc_qty', 'doc_cost', 'doc_cost_vat',
    ];

    protected $casts = [
        'doc_date' => 'date',
        'ref_date' => 'date',
        'transfer_out_date' => 'date',
        'posted_at' => 'datetime',
        'printed_at' => 'datetime',
        'sent_at' => 'datetime',
        'doc_price' => 'decimal:2',
        'doc_price_vat' => 'decimal:2',
        'doc_qty' => 'decimal:2',
        'doc_cost' => 'decimal:2',
        'doc_cost_vat' => 'decimal:2',
    ];

    public function items()
    {
        return $this->hasMany(MiscStockInItem::class);
    }

    public function creator()
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    /** The party the stock goes to / comes from — a supplier (legacy's "branch" was the supplier list). */
    public function supplier()
    {
        return $this->belongsTo(Supplier::class);
    }

    /** …or a branch, for the company warehouse and the few branch-only codes. */
    public function branch()
    {
        return $this->belongsTo(Branch::class);
    }
}
