<?php

namespace App\Models;

use App\Models\Concerns\HasAuditTrail;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Line item for a ServicingOrder.
 *
 *   - 'formal' parent (TDMS2 origin): carries price/amount/gross/vat and
 *     the SVCCODE/SVCP/SVCA service-charge model.
 *   - 'scan' parent (TSIX2OS origin): carries qty/uom/conversion plus
 *     scanner metadata (scanned_qty, scan_smancode, scan_stat) only;
 *     monetary and service-charge columns stay null until the parent
 *     header passes /complete.
 */
class ServicingOrderLine extends Model
{
    use HasAuditTrail;

    protected $guarded = [];

    /** Recalculated line aggregates — exclude from audit noise. */
    protected static array $auditExclude = [
        'updated_at',
        'amount', 'gross', 'vat', 'service_amount', 'discount_amount',
    ];

    protected $casts = [
        'dm_date' => 'date',
        'rr_date' => 'date',
        'expiry' => 'date',
        'taxable' => 'boolean',
        'with_serial' => 'boolean',
        'with_expiry' => 'boolean',
        'is_processed' => 'boolean',
    ];

    public function servicingOrder(): BelongsTo
    {
        return $this->belongsTo(ServicingOrder::class);
    }

    public function item(): BelongsTo
    {
        return $this->belongsTo(Item::class);
    }

    public function supplier(): BelongsTo
    {
        return $this->belongsTo(Supplier::class);
    }
}
