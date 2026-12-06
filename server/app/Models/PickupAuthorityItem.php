<?php

namespace App\Models;

use App\Models\Concerns\HasAuditTrail;
use Illuminate\Database\Eloquent\Model;

class PickupAuthorityItem extends Model
{
    use HasAuditTrail;

    protected $guarded = [];

    /**
     * Only exclude pure recalculated derivatives from audit.
     *
     * State-transition columns (scan_qty, si_qty, ...) ARE audited — they mark
     * real business events (scan, link to SI). The money columns below are
     * recomputed from qty + price + discounts on every save.
     */
    protected static array $auditExclude = [
        'updated_at',
        'amount',
        'gross',
        'vat',
        'disc_amount',
        'disc_total',
        'net_cost',
        'unit_net_cost',
        'supplier_cost',
    ];

    protected $casts = [
        'cm_date' => 'date',
        'si_date' => 'date',
        'expiry' => 'date',
        'qty' => 'decimal:2',
        'conversion' => 'decimal:2',
        'price' => 'decimal:2',
        'amount' => 'decimal:2',
        'gross' => 'decimal:2',
        'vat' => 'decimal:2',
        'disc_1' => 'decimal:2',
        'disc_2' => 'decimal:2',
        'disc_3' => 'decimal:2',
        'disc_4' => 'decimal:2',
        'disc_5' => 'decimal:2',
        'disc_amount' => 'decimal:2',
        'disc_total' => 'decimal:2',
        'net_cost' => 'decimal:2',
        'unit_net_cost' => 'decimal:2',
        'si_qty' => 'decimal:2',
        'si_conversion' => 'decimal:2',
        'supplier_cost' => 'decimal:2',
        'scan_qty' => 'decimal:2',
        'scan_conversion' => 'decimal:2',
        'volume' => 'decimal:2',
        'weight' => 'decimal:2',
        'taxable' => 'boolean',
        'with_serial' => 'boolean',
        'with_expiry' => 'boolean',
        'process_tag' => 'boolean',
    ];

    public function pickupAuthority()
    {
        return $this->belongsTo(PickupAuthority::class);
    }

    public function item()
    {
        return $this->belongsTo(Item::class);
    }
}
