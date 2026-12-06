<?php

namespace App\Models;

use App\Models\Concerns\HasAuditTrail;
use App\Models\Concerns\HasDocStatus;
use App\Models\Concerns\HasDocumentNumber;
use App\Models\Concerns\HasPayStatus;
use App\Models\Concerns\HasTeamLeadSnapshot;
use Illuminate\Database\Eloquent\Model;

class Picklist extends Model
{
    use HasAuditTrail;
    use HasDocStatus;
    use HasDocumentNumber;
    use HasPayStatus;
    use HasTeamLeadSnapshot;

    protected $guarded = [];

    /**
     * Mirror OrderSlip: exclude state-transition fields and recalculated totals
     * so explicit logAuditAction('posted'/'printed'/...) entries are not
     * duplicated by an auto "updated" row from the same update() call.
     */
    protected static array $auditExclude = [
        'updated_at',
        'updated_by',
        'doc_status_id',
        'printed_at',
        'printed_by',
        'team_lead_name', // derived snapshot of team_lead_id

        'gross_amount',
        'item_amount',
        'si_amount',
        'si_vat',
        'si_qty',
        'si_cost',
        'pay_amount',
        'balance',
        'return_amount',
        'return_cost',
        'item_discount_amount',
    ];

    protected function casts(): array
    {
        return [
            'picklist_date' => 'date',
            'delivery_date' => 'date',
            'due_date' => 'date',
            'scan_tag' => 'boolean',
            'posted_at' => 'datetime',
            'printed_at' => 'datetime',
            // Present only on the index() list query (derived EXISTS subselect).
            'has_overscan' => 'boolean',
        ];
    }

    public function lines()
    {
        return $this->hasMany(PicklistLine::class);
    }

    public function scanItems()
    {
        return $this->hasMany(PicklistScanItem::class);
    }

    public function customer()
    {
        return $this->belongsTo(Customer::class);
    }

    public function salesman()
    {
        return $this->belongsTo(Salesman::class);
    }

    public function teamLeader()
    {
        return $this->belongsTo(TeamLeader::class, 'team_lead_id');
    }

    public function creator()
    {
        return $this->belongsTo(User::class, 'created_by');
    }
}
