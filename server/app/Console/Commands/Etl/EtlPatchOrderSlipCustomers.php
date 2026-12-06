<?php

namespace App\Console\Commands\Etl;

use App\Models\Customer;
use App\Models\OrderSlip;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

/**
 * Backfill customer_id on already-migrated order slips whose legacy CUSTCODE
 * was a bare numeric ('8076') instead of the C-prefixed form ('C8076').
 *
 * The original ETL only matched CUSTCODE verbatim against customer.code,
 * so ~226 rows were left with a null customer_id even though a real customer
 * existed under the C-prefixed code. EtlOrderSlips now handles this on the
 * forward path; this command repairs rows that were imported before the fix.
 *
 * Idempotent: only touches rows where customer_id IS NULL and the recovery
 * succeeds, so it can be re-run safely on any deployment.
 */
class EtlPatchOrderSlipCustomers extends Command
{
    protected $signature = 'etl:patch-order-slip-customers
                            {--dry-run : Report what would change without writing}';

    protected $description = 'Backfill order_slips.customer_id for rows whose legacy CUSTCODE was a bare numeric (e.g. 8076 → C8076)';

    public function handle(): int
    {
        ini_set('memory_limit', '-1');

        $dryRun = (bool) $this->option('dry-run');

        $customerMap = Customer::whereNotNull('code')
            ->pluck('id', 'code')
            ->toArray();

        $candidates = OrderSlip::whereNull('customer_id')
            ->whereNotNull('id')
            ->pluck('id')
            ->all();

        $candidateCount = count($candidates);
        if ($candidateCount === 0) {
            $this->info('No order slips with null customer_id — nothing to patch.');

            return self::SUCCESS;
        }

        $this->info("Scanning {$candidateCount} candidate order slip(s)...");

        $bar = $this->output->createProgressBar($candidateCount);
        $bar->start();

        $matched = 0;
        $updated = 0;

        $apply = function () use ($candidates, $customerMap, $dryRun, $bar, &$matched, &$updated) {
            foreach (array_chunk($candidates, 5000) as $chunk) {
                $placeholders = implode(',', array_fill(0, count($chunk), '?'));
                $rows = DB::connection('legacy')->select(
                    "SELECT DOCNO, CUSTCODE FROM TOS1 WHERE DOCNO IN ({$placeholders})",
                    $chunk,
                );

                $updates = [];
                foreach ($rows as $row) {
                    $code = trim($row->CUSTCODE ?? '');
                    $code = $code !== '' ? rtrim($code, ',') : '';

                    if ($code === '' || ! preg_match('/^[0-9]+$/', $code)) {
                        continue;
                    }

                    $customerId = $customerMap['C'.$code] ?? null;
                    if ($customerId === null) {
                        continue;
                    }

                    $matched++;
                    $updates[$customerId][] = $row->DOCNO;
                }

                if (! $dryRun && ! empty($updates)) {
                    foreach ($updates as $customerId => $docNos) {
                        $updated += OrderSlip::whereIn('id', $docNos)
                            ->whereNull('customer_id')
                            ->update(['customer_id' => $customerId]);
                    }
                }

                $bar->advance(count($chunk));
            }
        };

        // Disable audit logging during bulk repair — these aren't user actions.
        OrderSlip::withoutAuditing($apply);

        $bar->finish();
        $this->newLine(2);

        if ($dryRun) {
            $this->info("Would patch {$matched} order slip(s). Run without --dry-run to apply.");
        } else {
            $this->info("Patched {$updated} order slip(s) (out of {$matched} matched).");
        }

        $remaining = OrderSlip::whereNull('customer_id')->count();
        $this->info("Remaining null-customer order slips: {$remaining} (unrecoverable — malformed or absent legacy CUSTCODE).");

        return self::SUCCESS;
    }
}
