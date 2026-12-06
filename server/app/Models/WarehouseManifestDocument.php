<?php

namespace App\Models;

use App\Models\Concerns\HasDocStatus;
use App\Models\Concerns\HasDocumentNumber;
use App\Models\Concerns\HasPayStatus;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class WarehouseManifestDocument extends Model
{
    use HasDocStatus;
    use HasDocumentNumber;
    use HasPayStatus;
    use SoftDeletes;

    protected $guarded = [];

    public function warehouseManifest()
    {
        return $this->belongsTo(WarehouseManifest::class);
    }

    public function lineItems()
    {
        return $this->hasMany(WarehouseManifestLineItem::class, 'doc_no', 'id');
    }

    public function customer()
    {
        return $this->belongsTo(Customer::class, 'customer_code', 'code');
    }

    public function salesman()
    {
        return $this->belongsTo(Salesman::class);
    }
}
