<?php

namespace App\Services;

use App\Models\DispatchClearing;
use App\Models\SalesInvoice;
use Illuminate\Support\Facades\DB;

/**
 * AR surrender — the separate "hand the credit invoices to AR collection" step,
 * distinct from post (legacy keeps many TDOs posted-but-not-surrendered). For
 * each ar_type='1' line it stamps the matching SI with ar_do (the team-lead NAME
 * snapshot — legacy ARDO is a name, not a doc link), ar_code (a collection-queue
 * code from ar_codes), ar_user_id + ar_at. It writes NO balance/stock — actual
 * AR collection still flows through ar_ledger_items.sales_invoice_id. Idempotent:
 * surrender refuses if already tagged ("A/R invoices already surrendered!").
 */
class DispatchClearingSurrenderService
{
    public static function surrender(DispatchClearing $dc, string $arCode, ?int $userId = null): DispatchClearing
    {
        if ($dc->status !== 'POSTED') {
            throw new \RuntimeException('Only POSTED dispatch clearings can surrender AR.');
        }

        $dc->load(['items', 'teamLeader']);

        if ((float) ($dc->amount_ar ?? 0) <= 0) {
            throw new \RuntimeException('This dispatch clearing has no AR amount to surrender.');
        }
        if (self::isSurrendered($dc)) {
            throw new \RuntimeException('A/R invoices already surrendered!');
        }

        // Legacy ARDO = team-lead NAME truncated to 15 chars (a snapshot, not FK).
        $arName = mb_substr((string) ($dc->team_lead_name ?? $dc->teamLeader?->name ?? ''), 0, 15);

        return DB::transaction(function () use ($dc, $arCode, $userId, $arName) {
            $tagged = 0;
            foreach ($dc->items as $line) {
                if ($line->ar_type !== '1') {
                    continue;
                }
                $si = SalesInvoice::where('id', $line->si_number)->first();
                if (! $si) {
                    continue;
                }
                $si->update([
                    'ar_do' => $arName,
                    'ar_code' => $arCode,
                    'ar_user_id' => $userId,
                    'ar_at' => now(),
                ]);
                $tagged++;
            }

            if ($tagged === 0) {
                throw new \RuntimeException('No matching AR invoices found to surrender.');
            }

            $dc->logAuditAction('surrendered', [], ['ar_code' => $arCode, 'invoices' => $tagged]);

            return $dc->fresh()->load('items');
        });
    }

    /** Reverse a surrender — clears the AR tags off the SIs. Idempotent. */
    public static function unsurrender(DispatchClearing $dc, ?int $userId = null): DispatchClearing
    {
        if ($dc->status !== 'POSTED') {
            throw new \RuntimeException('Only POSTED dispatch clearings can be un-surrendered.');
        }

        $dc->load('items');

        return DB::transaction(function () use ($dc, $userId) {
            $cleared = self::clearTags($dc);

            $dc->logAuditAction('unsurrendered', [], ['invoices' => $cleared]);
            $dc->update(['updated_by' => $userId]);

            return $dc->fresh()->load('items');
        });
    }

    /** True if any of this clearing's AR invoices are currently tagged. */
    public static function isSurrendered(DispatchClearing $dc): bool
    {
        $arSis = $dc->items->where('ar_type', '1')->pluck('si_number')->filter();
        if ($arSis->isEmpty()) {
            return false;
        }

        return SalesInvoice::whereIn('id', $arSis)->whereNotNull('ar_do')->exists();
    }

    /** Clear the AR-surrender tags off this clearing's SIs; returns the count. */
    public static function clearTags(DispatchClearing $dc): int
    {
        $cleared = 0;
        foreach ($dc->items as $line) {
            if ($line->ar_type !== '1') {
                continue;
            }
            $si = SalesInvoice::where('id', $line->si_number)->first();
            if (! $si || ! $si->ar_do) {
                continue;
            }
            $si->update(['ar_do' => null, 'ar_code' => null, 'ar_user_id' => null, 'ar_at' => null]);
            $cleared++;
        }

        return $cleared;
    }
}
