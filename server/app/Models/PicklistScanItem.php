<?php

namespace App\Models;

use App\Models\Concerns\HasAuditTrail;
use Illuminate\Database\Eloquent\Model;

class PicklistScanItem extends Model
{
    use HasAuditTrail;

    protected $guarded = [];

    /**
     * Only exclude pure recalculated derivatives from audit.
     *
     * The scan-workflow column (scanned_qty) IS audited — each scan is a real
     * business event, mirroring OrderSlipItem's os_qty/scan_qty treatment.
     */
    protected static array $auditExclude = [
        'updated_at',
        'amount',
    ];

    /**
     * Decimal casts. Without these, Postgres returns decimals as strings
     * ("100.00") while payloads send numbers (100) — Eloquent's dirty-check
     * then flags every no-op edit and the audit trail fills with phantom rows.
     */
    protected $casts = [
        'ordered_qty' => 'decimal:2',
        'scanned_qty' => 'decimal:2',
        'conversion' => 'decimal:2',
        'price' => 'decimal:2',
        'amount' => 'decimal:2',
        'discount_1' => 'decimal:2',
        'discount_2' => 'decimal:2',
        'discount_3' => 'decimal:2',
        'discount_4' => 'decimal:2',
        'discount_5' => 'decimal:2',
        'discount_additional' => 'decimal:2',
    ];

    public function picklist()
    {
        return $this->belongsTo(Picklist::class);
    }

    public function item()
    {
        return $this->belongsTo(Item::class);
    }
}
