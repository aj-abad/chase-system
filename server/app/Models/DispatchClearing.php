<?php

namespace App\Models;

use App\Models\Concerns\DerivesPostedStatus;
use App\Models\Concerns\HasAuditTrail;
use App\Models\Concerns\HasDocumentNumber;
use App\Models\Concerns\HasTeamLeadSnapshot;
use App\Services\DispatchClearingSurrenderService;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class DispatchClearing extends Model
{
    use DerivesPostedStatus;
    use HasAuditTrail;
    use HasDocumentNumber;
    use HasTeamLeadSnapshot;
    use SoftDeletes;

    protected $guarded = [];

    protected $appends = ['status'];

    /**
     * Only audit meaningful state changes, not recomputed reconciliation
     * totals. cancelled_reason is excluded per the cancel-reason convention
     * (the explicit `cancelled` logAuditAction carries the reason in metadata).
     */
    protected static array $auditExclude = [
        'updated_at', 'updated_by',
        'amount_wrr', 'amount_rs', 'amount_ar', 'amount_rcm',
        'amount_cash', 'amount_check', 'amount_cm', 'amount_cn',
        'rs_cash', 'rs_check', 'offset_cash', 'offset_check', 'offset_total',
        'check_count', 'ar_count', 'forced_ar_count', 'unused_check_count',
        'cancelled_reason',
    ];

    protected function casts(): array
    {
        return [
            'doc_date' => 'date',
            'delivery_date' => 'date',
            'posted_at' => 'datetime',
        ];
    }

    public function getStatusAttribute(): string
    {
        if ($this->cancelled_reason) {
            return 'CANCELLED';
        }

        if ($this->isPosted()) {
            return 'POSTED';
        }

        return 'OPEN';
    }

    /**
     * Whether this clearing's AR invoices are currently surrendered to the
     * collection queue. Lives on the SIs (ar_do), so only appended on the
     * detail response — never on the list (would N+1 the SI lookup per row).
     */
    public function getIsSurrenderedAttribute(): bool
    {
        if (! $this->relationLoaded('items')) {
            $this->load('items');
        }

        return DispatchClearingSurrenderService::isSurrendered($this);
    }

    public function teamLeader()
    {
        return $this->belongsTo(TeamLeader::class, 'team_lead_id');
    }

    public function creator()
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function items()
    {
        return $this->hasMany(DispatchClearingItem::class);
    }

    /** The released WRR this clearing reconciles (doc-number link, preserved as id). */
    public function wrr()
    {
        return $this->belongsTo(WarehouseManifest::class, 'wrr_doc', 'id');
    }

    /** The remittance slip paired with the WRR (doc-number link, preserved as id). */
    public function remittance()
    {
        return $this->belongsTo(PaymentRemittance::class, 'rs_doc', 'id');
    }
}
