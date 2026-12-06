<?php

namespace App\Console\Commands\Etl;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\Schema;
use Symfony\Component\Process\Process;

class EtlAll extends Command
{
    protected $signature = 'etl:all
        {--fresh}
        {--parallel : Run independent ETLs concurrently}
        {--concurrency=4 : Max parallel processes (default 4)}
        {--from-phase= : Skip to this phase number (0-based, parallel mode only)}';

    protected $description = 'Run all ETL commands in dependency order (use --parallel for concurrent execution)';

    public function handle(): int
    {
        $startTime = hrtime(true);

        $fresh = $this->option('fresh') ? ['--fresh' => true] : [];
        $parallel = $this->option('parallel');
        $concurrency = (int) $this->option('concurrency');

        // Disable FK constraints for the entire ETL run to avoid
        // constraint check overhead during inserts and allow any order
        Schema::disableForeignKeyConstraints();
        $this->info('Foreign key constraints disabled for ETL run.');

        try {
            $result = $parallel
                ? $this->runParallel($fresh, $concurrency)
                : $this->runSequential($fresh);

            // Bootstrap RBAC now that users exist. rbac:sync backfills users.role_id
            // from the legacy `level` string — without this every user lands role-less
            // and the whole API 403s — and seed-profiles seeds the starter matrix for
            // any role that has none yet. Both are idempotent. See config/rbac.php.
            if ($result === self::SUCCESS) {
                $this->newLine();
                $this->info('=== Bootstrapping RBAC (catalog + role assignment) ===');
                $this->call('rbac:sync');
                $this->call('rbac:seed-profiles');

                // New documents are numbered by each table's id sequence; one left
                // at or below the legacy MAX(id) reissues legacy doc numbers.
                $this->newLine();
                $this->info('=== Verifying id keys and sequences ===');
                $result = $this->call('db:check-keys', ['--fix' => true]);
            }

            return $result;
        } finally {
            Schema::enableForeignKeyConstraints();
            $this->info('Foreign key constraints re-enabled.');

            $elapsed = round((hrtime(true) - $startTime) / 1e9);
            $this->newLine();
            $this->info("Done in {$elapsed}s.");
        }
    }

    private function runSequential(array $fresh): int
    {
        $commands = $this->allCommandsFlat();
        $total = count($commands);

        foreach ($commands as $i => $command) {
            $step = $i + 1;
            $this->newLine();
            $this->info("=== [{$step}/{$total}] {$command} ===");
            $exitCode = $this->call($command, $fresh);

            if ($exitCode !== self::SUCCESS) {
                $this->error("Command {$command} failed with exit code {$exitCode}");

                return $exitCode;
            }
        }

        $this->newLine();
        $this->info('All ETL commands completed successfully.');

        return self::SUCCESS;
    }

    private function runParallel(array $fresh, int $concurrency): int
    {
        $phases = $this->parallelPhases();
        $freshFlag = isset($fresh['--fresh']) ? ' --fresh' : '';
        $artisan = base_path('artisan');
        $phpBin = PHP_BINARY;

        $fromPhase = $this->option('from-phase');
        $startAt = $fromPhase !== null ? (int) $fromPhase : 0;

        foreach ($phases as $phaseIndex => $groups) {
            if ($phaseIndex < $startAt) {
                $this->info("══════ Phase {$phaseIndex} ══════ (skipped)");

                continue;
            }

            $this->newLine();
            $this->info("══════ Phase {$phaseIndex} ══════");

            foreach ($groups as $group) {
                if (count($group) === 1) {
                    // Single command — run inline
                    $cmd = $group[0];
                    $this->info("  → {$cmd}");
                    $exitCode = $this->call($cmd, $freshFlag ? ['--fresh' => true] : []);
                    if ($exitCode !== self::SUCCESS) {
                        $this->error("Command {$cmd} failed with exit code {$exitCode}");

                        return $exitCode;
                    }
                } else {
                    // Multiple commands — run in parallel batches
                    $exitCode = $this->runGroup($group, $phpBin, $artisan, $freshFlag, $concurrency);
                    if ($exitCode !== self::SUCCESS) {
                        return $exitCode;
                    }
                }
            }
        }

        $this->newLine();
        $this->info('All ETL commands completed successfully (parallel mode).');

        return self::SUCCESS;
    }

    private function runGroup(array $commands, string $phpBin, string $artisan, string $freshFlag, int $concurrency): int
    {
        $pending = $commands;
        $running = [];

        while (! empty($pending) || ! empty($running)) {
            // Launch processes up to concurrency limit
            while (! empty($pending) && count($running) < $concurrency) {
                $cmd = array_shift($pending);
                $process = new Process([$phpBin, $artisan, $cmd, ...($freshFlag ? ['--fresh'] : [])]);
                $process->setTimeout(null);
                $process->start();
                $running[$cmd] = $process;
                $this->info("  ▶ Started {$cmd} (PID {$process->getPid()})");
            }

            // Poll for completions
            foreach ($running as $cmd => $process) {
                if (! $process->isRunning()) {
                    if ($process->getExitCode() !== 0) {
                        $this->error("  ✗ {$cmd} failed (exit {$process->getExitCode()})");
                        $this->line($process->getOutput());
                        $this->line($process->getErrorOutput());

                        // Kill remaining processes
                        foreach ($running as $p) {
                            if ($p->isRunning()) {
                                $p->stop(5);
                            }
                        }

                        return self::FAILURE;
                    }

                    $this->info("  ✓ {$cmd} done");
                    unset($running[$cmd]);
                }
            }

            if (! empty($running)) {
                usleep(250_000); // 250ms poll interval
            }
        }

        return self::SUCCESS;
    }

    /**
     * Flat list of all commands in dependency order (for sequential mode).
     */
    private function allCommandsFlat(): array
    {
        return [
            // Users first (needed for created_by/updated_by resolution)
            'etl:users',

            // Phase 1: Independent lookup tables
            'etl:departments',
            'etl:customer-types',
            'etl:customer-groups',
            'etl:areas',
            'etl:routes',
            'etl:salesman-groups',
            'etl:banks',
            'etl:depository-accounts',
            'etl:ar-codes',
            'etl:companies',
            'etl:modules',
            'etl:units-of-measure',
            'etl:bad-order-types',
            'etl:branches',
            'etl:discounts',
            'etl:add-ons',
            'etl:rounding-rules',
            'etl:vehicles',

            // Phase 1: Dependent master tables
            'etl:classifications',
            'etl:categories',
            'etl:sub-categories',
            'etl:suppliers',
            'etl:items',
            'etl:salesmen',
            'etl:customers',
            'etl:stock-locations',

            // Phase 1.5: Customer sub-tables (depend on customers)
            'etl:value-cards',
            'etl:value-points',
            'etl:customer-discounts',

            // Phase 2: Transaction tables
            'etl:sales-invoices',
            'etl:scan-invoices',
            'etl:scan-invoice-outstandings',
            'etl:scan-invoice-pending-items',
            'etl:scan-invoice-returns',
            'etl:van-loadings',
            'etl:order-slips',
            'etl:credit-memos',
            'etl:pickup-authorities',
            'etl:link-pickup-authorities',
            'etl:dispatch-clearings',
            'etl:warehouse-manifests',
            'etl:stock-receivings',
            'etl:payment-remittances',
            'etl:ar-ledgers',
            'etl:ar-payments',
            'etl:ar-cheques',          // after ar-payments: builds cheque register from check_amount>0 lines
            'etl:damage-memos',
            'etl:supplier-servicing',
            'etl:purchase-orders',
            'etl:physical-inventories',
            'etl:return-credit-notes',
            'etl:stock-movements',
            'etl:picklists',
            'etl:sales-invoice-extensions',
            'etl:sms-messages',

            // Phase 3: History tables (run after transactions)
            'etl:histories',

            // Phase 4: cn-db accounting transforms (acc.* / ar.* staging must be
            // loaded first via etl:run-payables / etl:run-credit-notes — those
            // parse large dumps and are kept out of etl:all on purpose).
            // ap-ledger needs vouchers/vendors, so it runs after transform-vouchers.
            'etl:transform-vouchers',
            'etl:transform-credit-notes',
            'etl:transform-ap-ledger',
            'etl:transform-ar-masters',
        ];
    }

    /**
     * Commands grouped into phases for parallel execution.
     * Each phase is an array of groups. Groups within a phase can
     * run concurrently. Phases run sequentially.
     */
    private function parallelPhases(): array
    {
        return [
            // Phase 0: Users (needed by all others for resolveUserId)
            [
                ['etl:users'],
            ],

            // Phase 1: All lookup tables (independent, small, run all at once)
            [
                [
                    'etl:departments',
                    'etl:customer-types',
                    'etl:customer-groups',
                    'etl:areas',
                    'etl:routes',
                    'etl:salesman-groups',
                    'etl:banks',
                    'etl:depository-accounts',
                    'etl:ar-codes',
                    'etl:companies',
                    'etl:modules',
                    'etl:units-of-measure',
                    'etl:bad-order-types',
                    'etl:branches',
                    'etl:discounts',
                    'etl:add-ons',
                    'etl:rounding-rules',
                    'etl:vehicles',
                ],
            ],

            // Phase 2: Master tables with hierarchy dependencies
            // classifications → categories → sub-categories (sequential)
            // suppliers, salesmen, customers, items are independent of each other
            // but items needs departments/classifications/categories/sub-categories/suppliers
            [
                ['etl:classifications'],
            ],
            [
                ['etl:categories'],
            ],
            [
                [
                    'etl:sub-categories',
                    'etl:suppliers',
                    'etl:salesmen',
                ],
            ],
            [
                [
                    'etl:items',
                    'etl:customers',
                    'etl:stock-locations',
                ],
            ],

            // Phase 2.5: Customer sub-tables (depend on customers)
            [
                [
                    'etl:value-cards',
                    'etl:value-points',
                    'etl:customer-discounts',
                ],
            ],

            // Phase 3: Large transaction tables (all independent — need items + customers)
            [
                [
                    'etl:sales-invoices',
                    'etl:order-slips',
                    'etl:credit-memos',
                    'etl:warehouse-manifests',
                    'etl:stock-receivings',
                    'etl:dispatch-clearings',
                    'etl:payment-remittances',
                    'etl:damage-memos',
                    'etl:supplier-servicing',
                    'etl:purchase-orders',
                    'etl:physical-inventories',
                    'etl:return-credit-notes',
                    'etl:stock-movements',
                    'etl:pickup-authorities',
                    'etl:ar-ledgers',
                    'etl:ar-payments',
                ],
            ],

            // Phase 3.5: Cross-link pickup authorities ↔ credit memos, and build
            // the cheque register from AR payments (needs ar-payments + the
            // sales_invoice_id resolution done in Phase 3 above).
            [
                ['etl:link-pickup-authorities'],
                ['etl:ar-cheques'],
            ],

            // Phase 4: Tables that depend on phase 3 data (sales_invoices, order_slips, etc.)
            [
                [
                    'etl:scan-invoices',
                    'etl:scan-invoice-outstandings',
                    'etl:scan-invoice-pending-items',
                    'etl:scan-invoice-returns',
                    'etl:van-loadings',
                    'etl:picklists',
                    'etl:sms-messages',
                ],
            ],

            // Phase 5: Tables that depend on phase 3+4 data
            [
                [
                    'etl:sales-invoice-extensions',
                    'etl:histories',
                ],
            ],

            // Phase 6: cn-db accounting transforms (acc.* / ar.* staging loaded
            // separately via etl:run-payables / etl:run-credit-notes). These three
            // are independent (separate staging + targets) so they run concurrently.
            [
                [
                    'etl:transform-vouchers',
                    'etl:transform-credit-notes',
                    'etl:transform-ar-masters',
                ],
            ],

            // Phase 7: ap-ledger needs the vendor/voucher id maps from
            // transform-vouchers, so it runs after Phase 6 completes.
            [
                ['etl:transform-ap-ledger'],
            ],
        ];
    }
}
