<?php

namespace App\Models;

use App\Models\Concerns\HasAuditTrail;
use App\Models\Concerns\HasDocStatus;
use App\Models\Concerns\HasDocumentNumber;
use App\Models\Concerns\HasTeamLeadSnapshot;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class WarehouseManifest extends Model
{
    use HasAuditTrail;
    use HasDocStatus;
    use HasDocumentNumber;
    use HasTeamLeadSnapshot;
    use SoftDeletes;

    protected $guarded = [];

    /**
     * Only audit meaningful state changes. Each status transition
     * (post/unpost/cancel/print) sets doc_status_id/updated_by via save() AND
     * records an explicit logAuditAction(...), so excluding these avoids a noisy
     * duplicate "updated" row per transition.
     */
    protected static array $auditExclude = [
        'updated_at',
        'updated_by',
        'doc_status_id',
        'cancelled_reason',
    ];

    public function teamLeader()
    {
        return $this->belongsTo(TeamLeader::class, 'team_lead_id');
    }

    public function creator()
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function documents()
    {
        return $this->hasMany(WarehouseManifestDocument::class);
    }

    public function lineItems()
    {
        return $this->hasMany(WarehouseManifestLineItem::class, 'wrr_no', 'id');
    }

    public function picklist()
    {
        return $this->belongsTo(Picklist::class, 'picklist_no');
    }
}
