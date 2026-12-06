<?php

namespace App\Services;

use App\Models\Site;
use Illuminate\Support\Facades\DB;

/**
 * Per-site credit-note number generator — faithful port of legacy
 * `f_gen_credit_code(as_site_code)`:
 *
 *     UPDATE ar.site SET max_credit_no = max_credit_no + 1 WHERE site_code = ?
 *     SELECT max_credit_no ...
 *     code = site_code + "-" + string(max_credit_no, "000000")   // 6-digit zero-pad
 *     UPDATE ar.site SET max_credit_code = code WHERE site_code = ?
 *
 * The counter lives on `sites.max_credit_no` (seeded from legacy `ar.site` by the
 * ETL), so there is no separate counter row. Must run inside a DB::transaction()
 * so the row lock is held until the credit-note insert commits (legacy defers its
 * commit to the Save event for the same reason).
 */
class CreditNoteNumberService
{
    public static function next(string $siteCode): string
    {
        $site = Site::where('site_code', $siteCode)->lockForUpdate()->first();

        if (! $site) {
            throw new \RuntimeException("Unknown credit-note site [{$siteCode}].");
        }

        $prefix = $siteCode.'-';
        $maxIssued = (int) DB::scalar(<<<'SQL'
            SELECT max(substring(substr(legacy_doc_no, length(?::text) + 1) FROM '^[0-9]+$')::bigint)
            FROM credit_notes
            WHERE starts_with(legacy_doc_no, ?)
        SQL, [$prefix, $prefix]);

        $site->max_credit_no = max((int) $site->max_credit_no, $maxIssued) + 1;
        $code = sprintf('%s-%06d', $siteCode, $site->max_credit_no);
        $site->max_credit_code = $code;
        $site->save();

        return $code;
    }
}
