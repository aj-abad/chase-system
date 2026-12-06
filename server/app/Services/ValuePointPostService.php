<?php

namespace App\Services;

use App\Models\CustomerValueCard;
use App\Models\DocStatus;
use App\Models\ValuePoint;
use Illuminate\Support\Facades\DB;

class ValuePointPostService
{
    public static function post(ValuePoint $vp, ?int $userId = null): ValuePoint
    {
        if ($vp->doc_status_name !== 'OPEN') {
            throw new \RuntimeException('Only OPEN value point transactions can be posted.');
        }

        return DB::transaction(function () use ($vp, $userId) {
            $vp->update([
                'doc_status_id' => DocStatus::idFor('POSTED'),
                'posted_at' => now(),
                'updated_by' => $userId,
            ]);

            static::recalculateCardTotals($vp->customer_value_card_id);

            return $vp;
        });
    }

    public static function cancel(ValuePoint $vp, ?int $userId = null, ?string $reason = null): ValuePoint
    {
        $statusName = DocStatus::nameFor($vp->doc_status_id);
        if ($statusName !== 'OPEN' && $statusName !== 'POSTED') {
            throw new \RuntimeException('Only OPEN or POSTED value point transactions can be cancelled.');
        }

        $wasPosted = $statusName === 'POSTED';

        return DB::transaction(function () use ($vp, $userId, $wasPosted) {
            $vp->update([
                'doc_status_id' => DocStatus::idFor('CANCELLED'),
                'cancelled_at' => now(),
                'updated_by' => $userId,
            ]);

            if ($wasPosted) {
                static::recalculateCardTotals($vp->customer_value_card_id);
            }

            return $vp;
        });
    }

    private static function recalculateCardTotals(int $cardId): void
    {
        $postedStatusId = DocStatus::idFor('POSTED');

        $totals = ValuePoint::where('customer_value_card_id', $cardId)
            ->where('doc_status_id', $postedStatusId)
            ->selectRaw("
                COALESCE(SUM(CASE WHEN type = 'earn' THEN total_points ELSE 0 END), 0) as total_earned,
                COALESCE(SUM(CASE WHEN type = 'redeem' THEN total_points ELSE 0 END), 0) as total_claimed
            ")
            ->first();

        CustomerValueCard::where('id', $cardId)->update([
            'total_earned' => $totals->total_earned,
            'total_claimed' => $totals->total_claimed,
        ]);
    }
}
