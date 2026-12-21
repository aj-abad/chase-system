<?php

namespace App\Services;

use App\Models\DispatchClearing;
use App\Models\WarehouseManifest;
use Illuminate\Support\Facades\DB;

/**
 * Post (finalize) a dispatch clearing. This is PURE RECONCILIATION — it does NOT
 * move stock and does NOT touch any SI balance (the balance was set at SI-post;
 * AR surrender is a separate step). Post just finalizes the reconciliation and
 * flips the released WRR's dispatch tag so it shows as cleared.
 */
class DispatchClearingPostService
{
    public static function post(DispatchClearing $dc, ?int $userId = null): DispatchClearing
    {
        if ($dc->status !== 'OPEN') {
            throw new \RuntimeException('Only OPEN dispatch clearings can be posted.');
        }

        return DB::transaction(function () use ($dc, $userId) {
            DispatchClearingFillService::remittanceFor($dc);
            if ($dc->wrr_doc) {
                WarehouseManifest::where('id', $dc->wrr_doc)->update([
                    'do_tag' => true,
                    'do_ref_no' => $dc->id,
                ]);
            }

            $dc->update([
                'posted_by_id' => $userId,
                'posted_at' => now(),
                'updated_by' => $userId,
            ]);

            $dc->logAuditAction('posted', ['status' => 'OPEN'], ['status' => 'POSTED']);

            return $dc->fresh()->load('items');
        });
    }
}
