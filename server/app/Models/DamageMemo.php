<?php

namespace App\Models;

use App\Models\Concerns\HasAuditTrail;
use App\Models\Concerns\HasDocStatus;
use App\Models\Concerns\HasDocumentNumber;
use App\Models\Concerns\HasPayStatus;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class DamageMemo extends Model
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
        'doc_status_id', 'pay_status_id', 'posted_at', 'printed_at', 'posted_by_id', 'printed_by_id',
        'gross_amount', 'item_amount', 'dm_amount', 'dm_vat', 'dm_qty', 'dm_cost',
        'discount_amount', 'item_discount_amount', 'pick_amount', 'pick_qty',
    ];

    protected $casts = [
        'doc_date' => 'date',
        'posted_at' => 'datetime',
        'printed_at' => 'datetime',
        'cancelled_at' => 'datetime',
    ];

    public function items()
    {
        return $this->hasMany(DamageMemoItem::class);
    }

    public function details()
    {
        return $this->hasMany(DamageMemoDetail::class);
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
