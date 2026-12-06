<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class SmsMessage extends Model
{
    protected $guarded = [];

    /** Awaiting parse/validate. */
    public const STATUS_PENDING = 'PENDING';

    /** Parsed + validated, order slip created (OPEN), awaiting biller post. */
    public const STATUS_POSTED = 'POSTED';

    /** Terminal error buckets — mirror the legacy SMSLISTU taxonomy. */
    public const STATUS_DUPLICATE = 'DUPLICATE';

    public const STATUS_INVALID_SALESMAN = 'INVALID_SALESMAN';

    public const STATUS_INVALID_TRX = 'INVALID_TRX';

    public const STATUS_INVALID_CUSTOMER = 'INVALID_CUSTOMER';

    public const STATUS_INVALID_ITEM = 'INVALID_ITEM';

    public const STATUS_UNPARSEABLE = 'UNPARSEABLE';

    /** Recognized AB bad-order — staged into the review queue (sms_bad_order_items). */
    public const STATUS_UNROUTED = 'UNROUTED';

    /** Review-queue resolutions for UNROUTED (AB) rows; NULL = pending review. */
    public const RESOLUTION_RESOLVED = 'RESOLVED';

    public const RESOLUTION_DISMISSED = 'DISMISSED';

    protected function casts(): array
    {
        return [
            'sent_at' => 'datetime',
            'received_at' => 'datetime',
            'processed_at' => 'datetime',
            'resolved_at' => 'datetime',
        ];
    }

    public function salesman()
    {
        return $this->belongsTo(Salesman::class);
    }

    public function customer()
    {
        return $this->belongsTo(Customer::class);
    }

    public function orderSlip()
    {
        return $this->belongsTo(OrderSlip::class);
    }

    public function badOrderItems()
    {
        return $this->hasMany(SmsBadOrderItem::class)->orderBy('line_number');
    }

    public function resolver()
    {
        return $this->belongsTo(User::class, 'resolved_by');
    }
}
