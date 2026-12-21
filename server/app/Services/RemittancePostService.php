<?php

namespace App\Services;

use App\Models\DocStatus;
use App\Models\PaymentRemittance;
use Illuminate\Support\Facades\DB;

class RemittancePostService
{
    public static function post(PaymentRemittance $rs, ?int $userId = null): PaymentRemittance
    {
        if ($rs->doc_status_name !== 'OPEN') {
            throw new \RuntimeException('Only OPEN remittance slips can be posted.');
        }

        if ($rs->rs_type === 'INVOICE' && (! $rs->ref_no || ! \App\Models\WarehouseManifest::find($rs->ref_no))) {
            throw new \RuntimeException('Select a valid WRR before posting an invoice remittance.');
        }
        if ($rs->rs_type === 'COLLECTION' && (! $rs->arl_no || ! \App\Models\ArLedger::find($rs->arl_no))) {
            throw new \RuntimeException('Select a valid AR List before posting a collection remittance.');
        }

        $cash = (float) ($rs->cash ?? 0);
        $cheque = (float) ($rs->cheque ?? 0);
        $prAmount = (float) ($rs->pr_amount ?? 0);

        if (round($cash + $cheque, 2) !== round($prAmount, 2)) {
            throw new \RuntimeException('Cash + Cheque must equal PR Amount.');
        }

        return DB::transaction(function () use ($rs, $userId) {
            $rs->update([
                'doc_status_id' => DocStatus::idFor('POSTED'),
                'posted_by_id' => $userId,
                'posted_at' => now(),
                'updated_by' => $userId,
            ]);

            return $rs;
        });
    }
}
