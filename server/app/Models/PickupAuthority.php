<?php

namespace App\Models;

use App\Models\Concerns\HasAuditTrail;
use App\Models\Concerns\HasDocStatus;
use App\Models\Concerns\HasDocumentNumber;
use App\Models\Concerns\HasPayStatus;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class PickupAuthority extends Model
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
     * transition (post/cancel/unpost) sets them via update() AND then records
     * an explicit logAuditAction('posted'/'cancelled'/...). Without this
     * exclusion every transition produces a duplicate "updated" row. The
     * money/quantity columns are recalculated from the line items on every
     * save, so excluding them keeps the trail to real intent changes.
     */
    protected static array $auditExclude = [
        'updated_at',
        'updated_by',
        'doc_status_id',
        'pay_status_id',
        'gross_amount',
        'item_amount',
        'cm_amount',
        'cm_vat',
        'cm_qty',
        'cm_cost',
        'disc_amount',
        'item_disc_amount',
        'due_date',
        'posted_at',
        'posted_by_id',
        'printed_at',
        'printed_by_id',
    ];

    protected $casts = [
        'doc_date' => 'date',
        'cm_date' => 'date',
        'si_date' => 'date',
        'ref_date' => 'date',
        'due_date' => 'date',
        'posted_at' => 'datetime',
        'printed_at' => 'datetime',
        'scan_tag' => 'boolean',
        'si_amount' => 'decimal:2',
        'gross_amount' => 'decimal:2',
        'pdisc_1' => 'decimal:2',
        'pdisc_2' => 'decimal:2',
        'pdisc_3' => 'decimal:2',
        'pdisc_4' => 'decimal:2',
        'pdisc_5' => 'decimal:2',
        'additional_disc' => 'decimal:2',
        'item_amount' => 'decimal:2',
        'cm_amount' => 'decimal:2',
        'cm_vat' => 'decimal:2',
        'cm_qty' => 'decimal:2',
        'cm_cost' => 'decimal:2',
        'disc_amount' => 'decimal:2',
        'item_disc_amount' => 'decimal:2',
        'volume' => 'decimal:2',
        'weight' => 'decimal:2',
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
        return $this->hasMany(PickupAuthorityItem::class);
    }

    public function creator()
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    /**
     * Credit memos generated from this pickup authority. Linked via the
     * pickup_authority_id FK (backfilled from legacy ref_no by
     * etl:link-pickup-authorities). Drives the unpost downstream guard.
     */
    public function creditMemos()
    {
        return $this->hasMany(CreditMemo::class, 'pickup_authority_id');
    }
}
