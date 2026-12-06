<?php

namespace App\Models;

use App\Models\Concerns\HasAuditTrail;
use Illuminate\Database\Eloquent\Model;

class StockReceivingItem extends Model
{
    use HasAuditTrail;

    protected $guarded = [];

    /** Recalculated cost derivatives excluded from audit noise. */
    protected static array $auditExclude = [
        'updated_at', 'rr_gross_cost', 'rr_item_cost', 'add_amount', 'vat',
        'net_cost', 'unit_net_cost', 'supplier_cost', 'po_amount',
    ];

    protected function casts(): array
    {
        return [
            'qty' => 'decimal:2',
            'scan_qty' => 'decimal:2',
            'conversion' => 'decimal:2',
            'rr_unit_cost' => 'decimal:2',
            'rr_gross_cost' => 'decimal:2',
            'discount_1' => 'decimal:2',
            'discount_2' => 'decimal:2',
            'discount_3' => 'decimal:2',
            'discount_4' => 'decimal:2',
            'discount_5' => 'decimal:2',
            'discount_additional' => 'decimal:2',
            'rr_item_cost' => 'decimal:2',
            'add_amount' => 'decimal:2',
            'vat' => 'decimal:2',
            'order_conversion' => 'decimal:2',
            'net_cost' => 'decimal:2',
            'unit_net_cost' => 'decimal:2',
            'po_cost' => 'decimal:2',
            'po_qty' => 'decimal:2',
            'po_conversion' => 'decimal:2',
            'po_amount' => 'decimal:2',
            'supplier_cost' => 'decimal:2',
            'taxable' => 'boolean',
            'with_serial' => 'boolean',
            'with_expiry' => 'boolean',
        ];
    }

    public function stockReceiving()
    {
        return $this->belongsTo(StockReceiving::class);
    }

    public function item()
    {
        return $this->belongsTo(Item::class);
    }
}
