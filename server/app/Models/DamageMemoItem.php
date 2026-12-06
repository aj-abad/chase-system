<?php

namespace App\Models;

use App\Models\Concerns\HasAuditTrail;
use Illuminate\Database\Eloquent\Model;

class DamageMemoItem extends Model
{
    use HasAuditTrail;

    protected $guarded = [];

    /** Recalculated line derivatives excluded from audit noise. */
    protected static array $auditExclude = [
        'updated_at', 'amount', 'gross', 'vat', 'discount_amount',
        'net_cost', 'unit_net_cost', 'supplier_cost',
    ];

    protected $casts = [
        'qty' => 'decimal:2',
        'conversion' => 'decimal:2',
        'amount' => 'decimal:2',
        'price' => 'decimal:2',
        'gross' => 'decimal:2',
        'vat' => 'decimal:2',
        'discount_1' => 'decimal:2',
        'discount_2' => 'decimal:2',
        'discount_3' => 'decimal:2',
        'discount_4' => 'decimal:2',
        'discount_5' => 'decimal:2',
        'discount_additional' => 'decimal:2',
        'discount_amount' => 'decimal:2',
        'net_cost' => 'decimal:2',
        'unit_net_cost' => 'decimal:2',
        'rr_qty' => 'decimal:2',
        'rr_conversion' => 'decimal:2',
        'supplier_cost' => 'decimal:2',
        'taxable' => 'boolean',
        'with_serial' => 'boolean',
        'with_expiry' => 'boolean',
        'process_tag' => 'boolean',
    ];

    public function damageMemo()
    {
        return $this->belongsTo(DamageMemo::class);
    }

    public function item()
    {
        return $this->belongsTo(Item::class);
    }
}
