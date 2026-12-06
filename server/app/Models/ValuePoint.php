<?php

namespace App\Models;

use App\Models\Concerns\HasDocStatus;
use App\Models\Concerns\HasDocumentNumber;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class ValuePoint extends Model
{
    use HasDocStatus;
    use HasDocumentNumber;
    use SoftDeletes;

    protected $guarded = [];

    protected $casts = [
        'doc_date' => 'date',
        'posted_at' => 'datetime',
        'cancelled_at' => 'datetime',
    ];

    public function customerValueCard()
    {
        return $this->belongsTo(CustomerValueCard::class);
    }

    public function items()
    {
        return $this->hasMany(ValuePointItem::class);
    }
}
