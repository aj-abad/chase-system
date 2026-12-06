<?php

namespace App\Models;

use App\Models\Concerns\HasAuditTrail;
use App\Models\Concerns\HasDocumentNumber;
use App\Models\Concerns\HasPayStatus;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class VanLoading extends Model
{
    use HasAuditTrail;
    use HasDocumentNumber;
    use HasPayStatus;
    use SoftDeletes;

    protected $guarded = [];

    /**
     * Only audit meaningful state changes, not recalculated totals. Every
     * transition (release/returns/post/unpost/cancel) sets `updated_by` and
     * recomputes the loaded/sold/return aggregates, then records an explicit
     * logAuditAction — without this exclusion each one would emit a noisy
     * "updated" row.
     */
    protected static array $auditExclude = [
        'updated_at',
        'updated_by',
        'loaded_qty',
        'loaded_value',
        'loaded_cost',
        'sold_qty',
        'sold_value',
        'return_amount',
        'return_cost',
    ];

    protected $casts = [
        'os_date' => 'date',
        'delivery_date' => 'date',
        'si_date' => 'date',
        'ref_date' => 'date',
        'due_date' => 'date',
        'posted_at' => 'datetime',
        'printed_at' => 'datetime',
    ];

    public function salesman()
    {
        return $this->belongsTo(Salesman::class);
    }

    public function creator()
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function lines()
    {
        return $this->hasMany(VanLoadingLine::class);
    }

    public function returns()
    {
        return $this->hasMany(VanLoadingReturn::class);
    }
}
