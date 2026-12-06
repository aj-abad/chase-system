<?php

namespace App\Services;

use App\Models\DispatchClearing;
use App\Models\WarehouseManifest;
use Illuminate\Support\Facades\DB;

/**
 * Reverse a posted dispatch clearing back to OPEN. Auto-un-surrenders first (so
 * no dangling AR tags survive on the SIs), clears the WRR's dispatch tag set on
 * post, and drops posted_by/posted_at. Post moved no stock and no SI balance, so
 * there is nothing else to reverse.
 */
class DispatchClearingUnpostService
{
    public static function unpost(DispatchClearing $dc, ?string $reason = null, ?int $userId = null): DispatchClearing
    {
        if ($dc->status !== 'POSTED') {
            throw new \RuntimeException('Only POSTED dispatch clearings can be unposted.');
        }

        $dc->load('items');

        return DB::transaction(function () use ($dc, $reason, $userId) {
            // Clear any AR surrender tags so the SIs aren't left in AR limbo.
            DispatchClearingSurrenderService::clearTags($dc);

            if ($dc->wrr_doc) {
                WarehouseManifest::where('id', $dc->wrr_doc)->update([
                    'do_tag' => false,
                    'do_ref_no' => null,
                ]);
            }

            $dc->update([
                'posted_by_id' => null,
                'posted_at' => null,
                'updated_by' => $userId,
            ]);

            $dc->logAuditAction(
                'unposted',
                ['status' => 'POSTED'],
                ['status' => 'OPEN'],
                $reason ? ['reason' => $reason] : [],
            );

            return $dc->fresh()->load('items');
        });
    }
}
