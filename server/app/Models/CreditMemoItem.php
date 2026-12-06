<?php

namespace App\Models;

use App\Models\Concerns\HasAuditTrail;
use Illuminate\Database\Eloquent\Model;

class CreditMemoItem extends Model
{
    use HasAuditTrail;

    protected $guarded = [];

    /**
     * Exclude pure recalculated derivatives from audit; the meaningful edits
     * (qty, return_type, item_id, si_rec_no) are kept. Mirrors SalesInvoiceItem.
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
     * Decimal/boolean casts so Postgres "100.00" strings compare equal to the
     * numeric payloads — without these every no-op edit dirties the model and the
     * audit trail fills with phantom rows. Mirrors SalesInvoiceItem.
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
        'si_qty' => 'decimal:2',
        'si_conversion' => 'decimal:2',
        'scan_qty' => 'decimal:2',
        'scan_conversion' => 'decimal:2',
        'supplier_cost' => 'decimal:2',
        'taxable' => 'boolean',
        'with_serial' => 'boolean',
        'with_expiry' => 'boolean',
    ];

    public function creditMemo()
    {
        return $this->belongsTo(CreditMemo::class);
    }

    public function item()
    {
        return $this->belongsTo(Item::class);
    }
}
