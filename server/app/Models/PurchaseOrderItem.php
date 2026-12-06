<?php

namespace App\Models;

use App\Models\Concerns\HasAuditTrail;
use Illuminate\Database\Eloquent\Model;

class PurchaseOrderItem extends Model
{
    use HasAuditTrail;

    protected $guarded = [];

    /** Recalculated cost derivatives + downstream fills excluded from audit noise. */
    protected static array $auditExclude = [
        'updated_at', 'po_item_cost', 'add_amount', 'vat',
        'net_cost', 'unit_net_cost', 'supplier_cost', 'unit_supplier_cost',
        'stocks', 'stocks_stockroom', 'stocks_selling_area', 'stocks_bin', 'rr_qty',
    ];

    protected function casts(): array
    {
        return [
            'qty' => 'decimal:2',
            'conversion' => 'decimal:2',
            'po_unit_cost' => 'decimal:2',
            'po_item_cost' => 'decimal:2',
            'add_amount' => 'decimal:2',
            'vat' => 'decimal:2',
            'order_conversion' => 'decimal:2',
            'net_cost' => 'decimal:2',
            'unit_net_cost' => 'decimal:2',
            'rr_qty' => 'decimal:2',
            'stocks' => 'decimal:2',
            'stocks_stockroom' => 'decimal:2',
            'stocks_selling_area' => 'decimal:2',
            'stocks_bin' => 'decimal:2',
            'supplier_cost' => 'decimal:2',
            'unit_supplier_cost' => 'decimal:2',
            'taxable' => 'boolean',
            'with_serial' => 'boolean',
            'with_expiry' => 'boolean',
            'process_tag' => 'boolean',
        ];
    }

    public function purchaseOrder()
    {
        return $this->belongsTo(PurchaseOrder::class);
    }

    public function item()
    {
        return $this->belongsTo(Item::class);
    }
}
