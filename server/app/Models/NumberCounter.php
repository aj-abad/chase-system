<?php

namespace App\Models;

use App\Services\NumberCounterService;
use Illuminate\Database\Eloquent\Model;

/**
 * Atomic document-number counter — one row per series (e.g. `ap:voucher_no`).
 * Replaces the legacy `acc.look` single-row counter table. Allocate values via
 * {@see NumberCounterService}, never by reading/writing directly.
 */
class NumberCounter extends Model
{
    protected $guarded = [];

    protected $casts = [
        'current_value' => 'integer',
    ];
}
