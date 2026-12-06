<?php

namespace App\Models;

use App\Models\Concerns\HasAuditTrail;
use App\Models\Concerns\HasDocStatus;
use App\Models\Concerns\HasDocumentNumber;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * Accounts-payable voucher header — sourced from cn-db `acc.voucher`.
 */
class Voucher extends Model
{
    use HasAuditTrail;
    use HasDocStatus;
    use HasDocumentNumber;
    use SoftDeletes;

    protected $guarded = [];

    protected static array $auditExclude = [
        'updated_at',
        'updated_by',
        'doc_status_id',
        'amount',
        'check_amount',
        'invoice_amount',
        'deduction_amount',
        'adjustment_amount',
        'ewt_amount',
    ];

    public function vendor()
    {
        return $this->belongsTo(Vendor::class);
    }

    public function deductions()
    {
        return $this->hasMany(VoucherDeduction::class);
    }

    public function accounts()
    {
        return $this->hasMany(VoucherAccount::class);
    }

    public function adjustments()
    {
        return $this->hasMany(VoucherAdjustment::class);
    }

    public function creator()
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function vendorInvoices()
    {
        return $this->hasMany(VendorInvoice::class);
    }

    public function journal()
    {
        return $this->belongsTo(Journal::class, 'journal_no', 'legacy_journal_no');
    }
}
