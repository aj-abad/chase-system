<?php

namespace App\Models;

use App\Models\Concerns\HasAuditTrail;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class PhysicalInventoryItem extends Model
{
    use HasAuditTrail;
    use SoftDeletes;

    protected $guarded = [];

    /**
     * Recalculated line derivatives excluded from audit noise. The count
     * snapshots — system_qty (pre-count on-hand), counted_qty, variance, and
     * final_count — are intentionally NOT excluded: they are the meaningful
     * point-in-time edits the trail must surface.
     */
    protected static array $auditExclude = [
        'updated_at',
        'unit_cost', 'unit_price',
    ];

    protected $casts = [
        'qty' => 'decimal:2',
        'conversion' => 'decimal:2',
        'system_qty' => 'decimal:2',
        'counted_qty' => 'decimal:2',
        'variance' => 'decimal:2',
        'warehouse_conversion' => 'decimal:2',
        'count_conversion' => 'decimal:2',
        'final_count' => 'decimal:2',
        'unit_cost' => 'decimal:2',
        'unit_price' => 'decimal:2',
        'taxable' => 'boolean',
        'is_processed' => 'boolean',
    ];

    public function physicalInventory()
    {
        return $this->belongsTo(PhysicalInventory::class);
    }

    public function item()
    {
        return $this->belongsTo(Item::class);
    }
}
