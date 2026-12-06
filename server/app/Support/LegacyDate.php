<?php

namespace App\Support;

use Carbon\Carbon;

class LegacyDate
{
    /**
     * Clarion epoch: December 28, 1800 — a Clarion standard date is the number
     * of days since then, so day 4 is January 1, 1801 (the documented first
     * valid date). This was 1800-12-31 until 2026-09-20, which put every
     * migrated date three days late: invoices landed on Sundays and on
     * December 25 / January 1, days the legacy data has none on, and a June
     * total read from Postgres disagreed with SQL Server until the window
     * was shifted by three days. Data migrated before the fix needs a re-run
     * of the ETL (or a −3-day shift of every legacy-sourced date).
     */
    private const EPOCH = '1800-12-28';

    /**
     * Convert a Clarion date integer (days since 1800-12-28) to a Carbon date.
     */
    public static function toDate(?int $days): ?Carbon
    {
        if (! $days || $days <= 0) {
            return null;
        }

        $date = Carbon::createFromFormat('Y-m-d', self::EPOCH)
            ->addDays($days)
            ->startOfDay();

        // Reject clearly bogus dates (garbage data in legacy DB)
        if ($date->year < 1900 || $date->year > 2100) {
            return null;
        }

        return $date;
    }

    /**
     * Convert Clarion date + time to a Carbon datetime.
     * Date = days since 1800-12-28.
     * Time = centiseconds (hundredths of a second) since midnight.
     */
    public static function toDateTime(?int $days, ?int $centiseconds = null): ?Carbon
    {
        $date = self::toDate($days);

        if (! $date) {
            return null;
        }

        if ($centiseconds && $centiseconds > 0) {
            $date->addSeconds(intdiv($centiseconds, 100));
        }

        return $date;
    }
}
