<?php

namespace App\Models;

use App\Models\Concerns\HasAuditTrail;
use App\Models\Concerns\HasDiscountTag;
use App\Models\Concerns\HasDocStatus;
use App\Models\Concerns\HasDocumentNumber;
use App\Models\Concerns\HasPayStatus;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class SalesInvoice extends Model
{
    use HasAuditTrail;
    use HasDiscountTag;
    use HasDocStatus;
    use HasDocumentNumber;
    use HasPayStatus;
    use SoftDeletes;

    public const NUMBER_COUNTER = 'sales:invoice_no';

    protected $guarded = [];

    /**
     * Only audit meaningful state changes, not recalculated totals.
     *
     * `updated_by`, `doc_status_id` and `pay_status_id` are excluded because
     * every state transition (post/cancel/unpost) sets them via save()/update()
     * AND records an explicit logAuditAction('posted'/'cancelled'/...). Without
     * this exclusion every transition would also produce a noisy "updated" row.
     * The amount/qty/cost/pay columns are server-recalculated on post — never a
     * meaningful user edit — so they are excluded too.
     */
    protected static array $auditExclude = [
        'updated_at',
        'updated_by',
        'doc_status_id',
        'pay_status_id',
        'gross_amount',
        'item_amount',
        'si_amount',
        'si_vat',
        'si_qty',
        'si_cost',
        'pay_amount',
        'pay_type',
        'balance',
        'return_amount',
        'return_cost',
        'discount_amount',
        'item_discount_amount',
        'si_number',
        'si_date',
        'due_date',
    ];

    public function customer()
    {
        return $this->belongsTo(Customer::class);
    }

    public function salesman()
    {
        return $this->belongsTo(Salesman::class);
    }

    public function items()
    {
        return $this->hasMany(SalesInvoiceItem::class);
    }

    public function creator()
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    /**
     * Parent order slip. `os_number` is a loose integer reference, not a true
     * FK — see docs/OS_SI_LINKAGE.md — but matching on the order slip's `id`
     * catches all post-migration data, mirroring OrderSlip::salesInvoices().
     */
    public function orderSlip()
    {
        return $this->belongsTo(OrderSlip::class, 'os_number', 'id');
    }
}
