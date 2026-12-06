<?php

namespace App\Models;

use App\Models\Concerns\HasAuditTrail;
use Illuminate\Database\Eloquent\Model;

class Item extends Model
{
    use HasAuditTrail;

    protected $guarded = [];

    /**
     * Stock quantities and activity timestamps are mutated by every posting
     * service, and the *_net columns are recalculated from their inputs —
     * auditing them would bury user edits in recalc noise.
     */
    protected static array $auditExclude = [
        'updated_by',
        'cost_net', 'unit_cost_net',
        'stock_selling_area', 'stock_stockroom', 'stock_bin',
        'stock_bad_order', 'stock_book', 'stock_on_order',
        'last_delivered_at', 'last_sold_at', 'last_inventory_at', 'last_adjusted_at',
    ];

    protected function casts(): array
    {
        return [
            'taxable' => 'boolean',
            'inactive' => 'boolean',
            'track_inventory' => 'boolean',
            'with_alias' => 'boolean',
            'with_serial' => 'boolean',
            'with_expiry' => 'boolean',
            'senior_discount' => 'boolean',
            'multi_supplier' => 'boolean',
            'last_delivered_at' => 'datetime',
            'last_sold_at' => 'datetime',
            'last_inventory_at' => 'datetime',
            'last_adjusted_at' => 'datetime',
        ];
    }

    public function department()
    {
        return $this->belongsTo(Department::class);
    }

    public function classification()
    {
        return $this->belongsTo(Classification::class);
    }

    public function category()
    {
        return $this->belongsTo(Category::class);
    }

    public function subCategory()
    {
        return $this->belongsTo(SubCategory::class);
    }

    public function supplier()
    {
        return $this->belongsTo(Supplier::class);
    }

    public function creator()
    {
        return $this->belongsTo(User::class, 'created_by');
    }
}
