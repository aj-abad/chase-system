<?php

namespace App\Models;

use App\Models\Concerns\HasAuditTrail;
use Illuminate\Database\Eloquent\Model;

class LocationTransferItem extends Model
{
    use HasAuditTrail;

    protected $guarded = [];

    /**
     * Recalculated line derivatives excluded from audit noise. Quantity columns
     * (qty, conversion) are intentionally NOT excluded — they are the meaningful
     * per-line edits the trail must surface.
     */
    protected static array $auditExclude = [
        'updated_at',
        'unit_price', 'item_price', 'unit_cost', 'item_cost', 'vat',
        'net_cost', 'unit_net_cost', 'supplier_cost',
    ];

    protected $casts = [
        'qty' => 'decimal:2',
        'conversion' => 'decimal:2',
        'unit_price' => 'decimal:2',
        'item_price' => 'decimal:2',
        'unit_cost' => 'decimal:2',
        'item_cost' => 'decimal:2',
        'vat' => 'decimal:2',
        'order_conversion' => 'decimal:2',
        'net_cost' => 'decimal:2',
        'unit_net_cost' => 'decimal:2',
        'supplier_cost' => 'decimal:2',
        'secondary_qty' => 'decimal:2',
        'taxable' => 'boolean',
        'with_serial' => 'boolean',
        'with_expiry' => 'boolean',
        'is_processed' => 'boolean',
    ];

    public function locationTransfer()
    {
        return $this->belongsTo(LocationTransfer::class);
    }

    public function item()
    {
        return $this->belongsTo(Item::class);
    }
}
