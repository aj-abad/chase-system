<?php

namespace App\Console\Commands;

use App\Models\Picklist;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

/**
 * Merge duplicate scan lines on picklists built before the scan list was
 * consolidated per item + UOM.
 *
 * Those picklists carry one line per order slip, so the same SKU appears
 * several times; scanning fills only the first, and the rest can never be
 * picked (SME finding 2026-09-19). This folds them into one line per item +
 * UOM — quantities summed, ordered and scanned alike — which is the shape
 * legacy always had and the shape new picklists are built in.
 *
 * Only picklists still in the scan pipeline are touched (OPEN, POSTED,
 * PRINTED): a RELEASED one has already been turned into a WRR against its
 * lines as they were, and a CANCELLED one is history. Idempotent.
 */
class ConsolidatePicklistScanItems extends Command
{
    protected $signature = 'picklists:consolidate-scan-items
                            {--dry-run : List what would change without writing}';

    protected $description = 'Merge duplicate item+UOM scan lines on picklists that are still scannable';

    public function handle(): int
    {
        $dry = (bool) $this->option('dry-run');

        $duplicated = DB::table('picklist_scan_items as s')
            ->join('picklists as p', 'p.id', '=', 's.picklist_id')
            ->join('doc_statuses as ds', 'ds.id', '=', 'p.doc_status_id')
            ->whereIn('ds.name', ['OPEN', 'POSTED', 'PRINTED'])
            ->groupBy('s.picklist_id', 's.item_id', 's.uom')
            ->havingRaw('count(*) > 1')
            ->pluck('s.picklist_id')
            ->unique()
            ->values();

        if ($duplicated->isEmpty()) {
            $this->info('No scannable picklist carries duplicate item+UOM lines.');

            return self::SUCCESS;
        }

        $this->info($duplicated->count().' picklist(s) to consolidate'.($dry ? ' (dry run)' : '').'.');
        $merged = 0;

        foreach ($duplicated as $picklistId) {
            $picklist = Picklist::with('scanItems')->find($picklistId);
            if (! $picklist) {
                continue;
            }

            $groups = $picklist->scanItems->groupBy(fn ($line) => $line->item_id.'-'.$line->uom);

            foreach ($groups as $lines) {
                if ($lines->count() < 2) {
                    continue;
                }

                $keep = $lines->sortBy([['sort_order', 'asc'], ['id', 'asc']])->first();
                $drop = $lines->reject(fn ($line) => $line->id === $keep->id);
                $ordered = round((float) $lines->sum('ordered_qty'), 2);
                $scanned = round((float) $lines->sum('scanned_qty'), 2);

                $this->line(sprintf(
                    '  picklist %d · item %s (%s): %d lines → %s/%s',
                    $picklist->id, $keep->item_id, $keep->uom, $lines->count(), $scanned, $ordered,
                ));

                if ($dry) {
                    continue;
                }

                DB::transaction(function () use ($keep, $drop, $ordered, $scanned) {
                    $keep->update([
                        'ordered_qty' => $ordered,
                        // A pre-existing over-scan is capped here rather than
                        // carried over: the merged line is what the warehouse
                        // now works against.
                        'scanned_qty' => min($scanned, $ordered),
                        'amount' => round((float) $keep->amount + (float) $drop->sum('amount'), 2),
                    ]);
                    foreach ($drop as $line) {
                        $line->delete();
                    }
                });

                $merged++;
            }

            if (! $dry) {
                $picklist->logAuditAction('scan_items_consolidated', null, null, ['merged_groups' => $merged]);
            }
        }

        $this->info($dry ? 'Dry run complete.' : "Consolidated {$merged} item group(s).");

        return self::SUCCESS;
    }
}
