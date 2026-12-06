<?php

namespace App\Models;

use App\Models\Concerns\HasAuditTrail;
use App\Models\Concerns\HasDiscountTag;
use Illuminate\Database\Eloquent\Model;

class SalesInvoiceItem extends Model
{
    use HasAuditTrail;
    use HasDiscountTag;

    protected $guarded = [];

    /**
     * Only exclude pure recalculated derivatives from audit.
     *
     * State-transition columns (os_qty, scan_qty, return_qty, ...) ARE audited —
     * they mark real business events (post, scan, return).
     */
    protected static array $auditExclude = [
        'updated_at',
        'amount',
        'gross',
        'vat',
        'discount_amount',
        'net_cost',
        'unit_net_cost',
        'supplier_cost',
    ];

    /**
     * Decimal/boolean/date casts. Without these, Postgres returns decimals as
     * strings like "100.00" while payloads send numbers like 100 — Eloquent's
     * dirty-check then flags every no-op edit and the audit trail fills with
     * phantom rows.
     */
    protected $casts = [
        'qty' => 'decimal:2',
        'price' => 'decimal:2',
        'conversion' => 'decimal:2',
        'amount' => 'decimal:2',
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
        'os_qty' => 'decimal:2',
        'os_conversion' => 'decimal:2',
        'return_qty' => 'decimal:2',
        'return_conversion' => 'decimal:2',
        'scan_qty' => 'decimal:2',
        'scan_conversion' => 'decimal:2',
        'supplier_cost' => 'decimal:2',
        'taxable' => 'boolean',
        'with_serial' => 'boolean',
        'with_expiry' => 'boolean',
    ];

    public function salesInvoice()
    {
        return $this->belongsTo(SalesInvoice::class);
    }

    public function item()
    {
        return $this->belongsTo(Item::class);
    }
}
