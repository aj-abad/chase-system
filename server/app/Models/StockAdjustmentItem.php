<?php

namespace App\Models;

use App\Models\Concerns\HasAuditTrail;
use Illuminate\Database\Eloquent\Model;

class StockAdjustmentItem extends Model
{
    use HasAuditTrail;

    protected $guarded = [];

    /**
     * Recalculated line derivatives excluded from audit noise. The signed
     * adjustment quantity (qty), conversion, and the per-line location /
     * adjustment_type / remarks are intentionally NOT excluded — they are the
     * meaningful per-line edits the trail must surface.
     */
    protected static array $auditExclude = [
        'updated_at',
    ];

    protected $casts = [
        'qty' => 'decimal:2',
        'conversion' => 'decimal:2',
    ];

    public function stockAdjustment()
    {
        return $this->belongsTo(StockAdjustment::class);
    }

    public function item()
    {
        return $this->belongsTo(Item::class);
    }
}
