<?php

namespace App\Services;

use App\Models\ArLedger;
use Illuminate\Support\Facades\DB;

class ArLedgerPostService
{
    /**
     * Post an AR ledger — updates linked SIs with payment info.
     */
    public static function post(ArLedger $arl, ?int $userId = null): ArLedger
    {
        if ($arl->status !== 'OPEN') {
            throw new \RuntimeException('Only OPEN AR ledgers can be posted.');
        }

        $arl->load('items');

        return DB::transaction(function () use ($arl, $userId) {
            // New collection lists record the collection without applying it to invoices.
            $arl->invoice_effects_applied = false;

            // Recalculate header totals
            $arl->total_collection = $arl->items->sum('pay_amount');

            // Tag remittance slip if linked
            if ($arl->rs_no) {
                $arl->rs_tag = true;
            }

            $arl->posted_by_id = $userId;
            $arl->posted_at = now();
            $arl->updated_by = $userId;
            $arl->save();

            return $arl;
        });
    }
}
