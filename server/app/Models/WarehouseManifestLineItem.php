<?php

namespace App\Models;

use App\Models\Concerns\HasDiscountTag;
use App\Services\WrrService;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * A released line on a WRR document (legacy TRXWRR2 / TMPTSIFK2).
 *
 * Generated from the picklist's scanned quantities by {@see WrrService},
 * then editable by the biller until the WRR is posted — the WRR is the last
 * point where a released line can be corrected before the invoice is cut.
 */
class WarehouseManifestLineItem extends Model
{
    use HasDiscountTag;

    protected $guarded = [];

    protected $casts = [
        'taxable' => 'boolean',
        'with_serial' => 'boolean',
        'with_expiry' => 'boolean',
        'expiry' => 'date',
    ];

    public function item(): BelongsTo
    {
        return $this->belongsTo(Item::class);
    }

    public function document(): BelongsTo
    {
        return $this->belongsTo(WarehouseManifestDocument::class, 'doc_no');
    }

    public function supplier(): BelongsTo
    {
        return $this->belongsTo(Supplier::class);
    }
}
