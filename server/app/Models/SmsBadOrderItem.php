<?php

namespace App\Models;

use App\Support\BadOrderReason;
use Illuminate\Database\Eloquent\Model;

/**
 * One parsed line of an AB bad-order SMS (item + qty + uom + BOTYPE reason),
 * persisted at ingestion so the review queue can render without re-parsing.
 */
class SmsBadOrderItem extends Model
{
    protected $guarded = [];

    protected $appends = ['reason_label'];

    protected function casts(): array
    {
        return [
            'qty' => 'decimal:2',
            'line_number' => 'integer',
            'reason_code' => 'integer',
        ];
    }

    public function getReasonLabelAttribute(): ?string
    {
        return BadOrderReason::label($this->reason_code);
    }

    public function smsMessage()
    {
        return $this->belongsTo(SmsMessage::class);
    }

    public function item()
    {
        return $this->belongsTo(Item::class);
    }
}
