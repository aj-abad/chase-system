<?php

namespace App\Models;

use App\Models\Concerns\HasAuditTrail;
use Illuminate\Database\Eloquent\Model;

class VanLoadingLine extends Model
{
    use HasAuditTrail;

    protected $guarded = [];

    /** Recalculated line aggregates — don't audit them as state changes. */
    protected static array $auditExclude = [
        'updated_at',
        'van_invoice_price',
        'van_invoice_cost',
        'amount',
        'scanned_qty',
    ];

    protected $casts = [
        'qty' => 'decimal:2',
        'conversion' => 'decimal:2',
        'van_unit_price' => 'decimal:2',
        'van_invoice_price' => 'decimal:2',
        'van_unit_cost' => 'decimal:2',
        'van_invoice_cost' => 'decimal:2',
        'taxable' => 'boolean',
        'with_serial' => 'boolean',
        'with_expiry' => 'boolean',
    ];

    public function vanLoading()
    {
        return $this->belongsTo(VanLoading::class);
    }

    public function item()
    {
        return $this->belongsTo(Item::class);
    }
}
