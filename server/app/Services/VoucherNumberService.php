<?php

namespace App\Services;

use Illuminate\Support\Facades\DB;

/**
 * Voucher numbering — faithful port of the legacy "New voucher" flow
 * (w_ap_list_voucher → cb_6). Two counters move together:
 *
 *   - the GLOBAL PK series `voucher_no_max`  → `legacy_voucher_no` (shared by both types)
 *   - a per-type DISPLAY series              → `voucher_code` = prefix + per-type seq
 *       EXPENSE → expense_voucher_no_max (prefix "E-")
 *       SUPPLIER → vendor_voucher_no_max  (prefix "S-")
 *
 * Both increments happen under the counter row locks (NumberCounterService), so
 * this must run inside a DB::transaction(). Replaces the legacy increment-then-read
 * race on `acc.look`.
 */
class VoucherNumberService
{
    /**
     * @return array{voucher_no: int, voucher_code: string, is_expense: string}
     */
    public static function next(string $type): array
    {
        $voucherNo = NumberCounterService::next('ap:voucher_no', (int) DB::table('vouchers')->max('legacy_voucher_no'));
        $expense = strtoupper($type) === 'EXPENSE';
        $series = $expense ? 'ap:voucher:expense' : 'ap:voucher:vendor';
        $pattern = $expense ? '^E-([0-9]+)$' : '^S-([0-9]+)$';
        $maxDisplayNumber = (int) DB::scalar('SELECT max(substring(voucher_code FROM ?)::bigint) FROM vouchers', [$pattern]);

        return [
            'voucher_no' => $voucherNo,
            'voucher_code' => NumberCounterService::nextCode($series, $maxDisplayNumber)['code'],
            'is_expense' => $expense ? 'Y' : 'N',
        ];
    }
}
