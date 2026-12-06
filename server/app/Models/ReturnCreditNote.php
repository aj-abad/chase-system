<?php

namespace App\Models;

use App\Models\Concerns\HasAuditTrail;
use App\Models\Concerns\HasDocStatus;
use App\Models\Concerns\HasPayStatus;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * Return credit note — sourced from the SQL Server RMS `TCN1` table.
 *
 * Header-only document (no line items) that credits a customer against a
 * sales invoice, referencing either an AR payment (ref_type 'ARP') or a
 * delivery order (ref_type 'TDO'). Distinct from {@see CreditNote}, which is
 * the high-volume cn-db accounting credit-note system.
 */
class ReturnCreditNote extends Model
{
    use HasAuditTrail;
    use HasDocStatus;
    use HasPayStatus;
    use SoftDeletes;

    protected $guarded = [];

    protected static array $auditExclude = [
        'updated_at',
        'updated_by',
        'doc_status_id',
        'pay_status_id',
        'amount',
        'vatable_amount',
        'credit_amount',
    ];

    public function customer()
    {
        return $this->belongsTo(Customer::class);
    }

    public function creator()
    {
        return $this->belongsTo(User::class, 'created_by');
    }
}
