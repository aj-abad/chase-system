<?php

namespace App\Models;

use App\Models\Concerns\HasAuditTrail;
use App\Models\Concerns\HasDocStatus;
use App\Models\Concerns\HasDocumentNumber;
use App\Models\Concerns\HasPayStatus;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class OrderSlip extends Model
{
    use HasAuditTrail;
    use HasDocStatus;
    use HasDocumentNumber;
    use HasPayStatus;
    use SoftDeletes;

    protected $guarded = [];

    /**
     * Only audit meaningful state changes, not recalculated totals.
     *
     * `updated_by` and `doc_status_id` are excluded because every state
     * transition (post/cancel/unpost/print) sets them via update() AND then
     * records an explicit logAuditAction('posted'/'cancelled'/...). Without
     * this exclusion every transition produces a duplicate "updated" row.
     */
    protected static array $auditExclude = [
        'updated_at',
        'updated_by',
        'doc_status_id',
        'gross_amount',
        'item_amount',
        'os_amount',
        'os_vat',
        'os_qty',
        'os_cost',
        'pay_amount',
        'balance',
        'return_amount',
        'return_cost',
        'item_discount_amount',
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
        return $this->hasMany(OrderSlipItem::class);
    }

    public function creator()
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function picklists()
    {
        return $this->belongsToMany(Picklist::class, 'picklist_lines', 'order_slip_id', 'picklist_id');
    }

    /**
     * `os_number` is a loose integer reference, not a true FK — see
     * docs/OS_SI_LINKAGE.md. It holds the order-slip document number, which
     * is now preserved as the order slip's `id`, so matching on `$os->id`
     * links directly and mirrors what OrderSlipController::unpost() uses.
     */
    public function warehouseManifestDocuments()
    {
        return $this->hasMany(WarehouseManifestDocument::class, 'os_number', 'id');
    }

    public function salesInvoices()
    {
        return $this->hasMany(SalesInvoice::class, 'os_number', 'id');
    }
}
