<?php

namespace App\Models;

use App\Models\Concerns\HasAuditTrail;
use App\Models\Concerns\HasDocStatus;
use App\Models\Concerns\HasDocumentNumber;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class PhysicalInventory extends Model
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
    ];

    protected $casts = [
        'doc_date' => 'date',
        'posted_at' => 'datetime',
        'printed_at' => 'datetime',
    ];

    /**
     * Cascade the header's soft-delete to its count lines. A DB
     * `cascadeOnDelete` FK only fires on a hard DELETE, so a parent
     * soft-delete (an UPDATE) would otherwise orphan the child rows.
     */
    protected static function booted(): void
    {
        static::deleting(function (PhysicalInventory $pi) {
            if ($pi->isForceDeleting()) {
                $pi->items()->forceDelete();
            } else {
                $pi->items()->delete();
            }
        });

        static::restoring(function (PhysicalInventory $pi) {
            $pi->items()->withTrashed()->restore();
        });
    }

    public function supplier()
    {
        return $this->belongsTo(Supplier::class);
    }

    public function items()
    {
        return $this->hasMany(PhysicalInventoryItem::class);
    }

    public function creator()
    {
        return $this->belongsTo(User::class, 'created_by');
    }
}
