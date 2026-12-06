<?php

namespace App\Models;

use App\Models\Concerns\HasAuditTrail;
use App\Models\Concerns\HasDocStatus;
use App\Models\Concerns\HasDocumentNumber;
use App\Models\Concerns\HasPayStatus;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * Credit note — sourced from the cn-db accounting system (`ar.credit_note`).
 *
 * High-volume AR credit / returns document keyed by an alphanumeric series
 * number (e.g. SOR-005204). The customer link is by legacy code string
 * (`customer_code`); the FK to the canonical `customers` table is deferred
 * until the cn-db ↔ RMS customer crosswalk is built. Distinct from
 * {@see ReturnCreditNote}, which is the RMS (TCN1) return-credit document.
 */
class CreditNote extends Model
{
    use HasAuditTrail;
    use HasDocStatus;
    use HasDocumentNumber;
    use HasPayStatus;
    use SoftDeletes;

    protected $guarded = [];

    protected static array $auditExclude = [
        'updated_at',
        'updated_by',
        'doc_status_id',
        'pay_status_id',
        'total_amount',
    ];

    public function items()
    {
        return $this->hasMany(CreditNoteItem::class);
    }

    public function creator()
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function cnCustomer()
    {
        return $this->belongsTo(CnCustomer::class, 'customer_code', 'legacy_code');
    }

    public function site()
    {
        return $this->belongsTo(Site::class, 'site_code', 'site_code');
    }

    public function principal()
    {
        return $this->belongsTo(Principal::class, 'principal_code', 'principal_code');
    }

    public function program()
    {
        return $this->belongsTo(Program::class, 'program_code', 'program_code');
    }
}
