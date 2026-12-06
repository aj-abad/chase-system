<?php

namespace App\Console\Commands\Etl;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

class EtlReconcile extends Command
{
    protected $signature = 'etl:reconcile
        {--check= : Run a specific check (counts, encoding, fkeys, orphans, dates, financials)}';

    protected $description = 'Run post-migration reconciliation checks against PostgreSQL (and optionally legacy SQL Server)';

    private bool $legacyAvailable = false;

    private int $issueCount = 0;

    public function handle(): int
    {
        $this->legacyAvailable = $this->testLegacyConnection();

        $check = $this->option('check');
        $checks = [
            'counts' => 'checkRowCounts',
            'encoding' => 'checkEncoding',
            'fkeys' => 'checkForeignKeys',
            'orphans' => 'checkOrphans',
            'dates' => 'checkDates',
            'financials' => 'checkFinancials',
        ];

        if ($check) {
            if (! isset($checks[$check])) {
                $this->error("Unknown check: {$check}. Valid: ".implode(', ', array_keys($checks)));

                return self::FAILURE;
            }
            $this->{$checks[$check]}();
        } else {
            foreach ($checks as $method) {
                $this->{$method}();
                $this->newLine();
            }
        }

        $this->newLine();
        if ($this->issueCount === 0) {
            $this->info('All checks passed.');
        } else {
            $this->warn("{$this->issueCount} issue(s) found. Review output above.");
        }

        return $this->issueCount > 0 ? self::FAILURE : self::SUCCESS;
    }

    // ──────────────────────────────────────────────
    // 1. Row Counts
    // ──────────────────────────────────────────────

    /**
     * Map of Postgres table → legacy SQL Server table name.
     * Used for live-querying legacy counts when the connection is available.
     */
    private function legacyTableMap(): array
    {
        return [
            // Master
            'customer_types' => 'CUSTTYPE',
            'bad_order_types' => 'BOTYPE',
            'items' => 'ITEMS',
            // Transaction headers
            'sales_invoices' => ['TSI1', 'TSIX1'],
            'sales_invoice_items' => ['TSI2', 'TSIX2'],
            'order_slips' => 'TOS1',
            'order_slip_items' => 'TOS2',
            'credit_memos' => 'TCM1',
            'credit_memo_items' => 'TCM2',
            'dispatch_clearings' => 'TDO1',
            'dispatch_clearing_items' => 'TDO2',
            'warehouse_manifests' => 'WRR1',
            'warehouse_manifest_documents' => 'WRR2',
            'warehouse_manifest_line_items' => 'WRR3',
            'stock_receivings' => 'TRR1',
            'stock_receiving_items' => 'TRR2',
            'stock_receiving_batches' => 'TRR4',
            'ar_ledgers' => 'ARL1',
            'ar_ledger_items' => 'ARL2',
            'ar_payments' => 'ARP1',
            'ar_payment_items' => 'ARP2',
            'scan_invoice_returns' => 'TSIXR1',
            'scan_invoice_return_items' => 'TSIXR2',
            'van_loadings' => 'TSIXV1',
            'van_loading_lines' => 'TSIXV2',
            'van_loading_returns' => 'TSIXV3',
            'pickup_authorities' => 'TCMA1',
            'pickup_authority_items' => 'TCMA2',
            'payment_remittances' => 'TPRX1',
            'payment_remittance_items' => 'TPRX2',
            'cash_denominations' => 'TPRXC',
            'cashier_deposits' => 'TPRXD',
            'cashier_switchings' => 'TPRXSW',
            'damage_memos' => 'TDM1',
            'damage_memo_items' => 'TDM2',
            'damage_memo_details' => 'TDM3',
            // TDMS1/TDMS2 migrate to servicing_orders (consignment + commission),
            // not debit_memos (retired). TDMS3 is the legacy posted-snapshot table
            // with no new-system equivalent, so it has no count target.
            'servicing_orders' => 'TDMS1',
            'servicing_order_lines' => 'TDMS2',
            'purchase_orders' => 'TPO1',
            'purchase_order_items' => 'TPO2',
            'physical_inventories' => 'TPI1',
            'physical_inventory_items' => 'TPI2',
            'return_credit_notes' => 'TCN1',
            'location_transfers' => 'TLT1',
            'location_transfer_items' => 'TLT2',
            'transfer_ins' => 'TTI1',
            'transfer_in_items' => 'TTI2',
            'transfer_outs' => 'TTO1',
            'transfer_out_items' => 'TTO2',
            'misc_stock_ins' => 'TMSCI1',
            'misc_stock_in_items' => 'TMSCI2',
            'misc_stock_outs' => 'TMSCO1',
            'misc_stock_out_items' => 'TMSCO2',
            'stock_adjustments' => 'TSA1',
            'item_histories' => 'ITMHIST',
            'customer_histories' => 'CUSTHIST',
            'cost_histories' => 'COSTHIST',
            'supplier_histories' => 'SUPPHIST',
            'sales_invoice_archives' => 'TSI1A',
            'sales_invoice_item_extensions' => 'TSI2x4',
        ];
    }

    private function checkRowCounts(): void
    {
        $this->info('=== 1. Row Counts ===');

        // Postgres tables to check. All tables with a known legacy counterpart
        // are validated against live legacy counts (or hardcoded fallbacks).
        $tables = [
            // Master tables
            'departments', 'customer_types', 'customer_groups', 'areas', 'routes',
            'salesman_groups', 'banks', 'depository_accounts', 'ar_codes',
            'companies', 'modules', 'units_of_measure', 'bad_order_types',
            'branches', 'discounts', 'add_ons', 'rounding_rules', 'vehicles',
            'suppliers', 'classifications', 'categories', 'sub_categories',
            'items', 'salesmen', 'customers',
            // Transaction tables
            'sales_invoices', 'sales_invoice_items',
            'order_slips', 'order_slip_items',
            'credit_memos', 'credit_memo_items',
            'dispatch_clearings', 'dispatch_clearing_items',
            'warehouse_manifests', 'warehouse_manifest_documents', 'warehouse_manifest_line_items',
            'stock_receivings', 'stock_receiving_items', 'stock_receiving_batches',
            'ar_ledgers', 'ar_ledger_items',
            'ar_payments', 'ar_payment_items',
            // Scan module tables
            'scan_invoice_outstandings', 'scan_invoice_pending_items',
            'scan_invoice_returns', 'scan_invoice_return_items',
            'van_loadings', 'van_loading_lines', 'van_loading_returns',
            // Pickup authorities
            'pickup_authorities', 'pickup_authority_items',
            // Payment remittances
            'payment_remittances', 'payment_remittance_items',
            'cash_denominations', 'cashier_deposits', 'cashier_switchings',
            // Damage memos & servicing orders (TDMS → servicing_orders, not the
            // retired debit_memos)
            'damage_memos', 'damage_memo_items', 'damage_memo_details',
            'servicing_orders', 'servicing_order_lines',
            // Purchase orders
            'purchase_orders', 'purchase_order_items',
            // Physical inventory
            'physical_inventories', 'physical_inventory_items',
            // Return credit notes (TCN1)
            'return_credit_notes',
            // Stock movements
            'location_transfers', 'location_transfer_items',
            'transfer_ins', 'transfer_in_items',
            'transfer_outs', 'transfer_out_items',
            'misc_stock_ins', 'misc_stock_in_items',
            'misc_stock_outs', 'misc_stock_out_items',
            'stock_adjustments',
            // History tables
            'item_histories', 'customer_histories', 'cost_histories', 'supplier_histories',
            // SI extensions
            'sales_invoice_archives', 'sales_invoice_item_extensions',
        ];

        $legacyMap = $this->legacyTableMap();
        $rows = [];

        foreach ($tables as $table) {
            $pgCount = DB::table($table)->count();
            $legacyCount = null;
            $source = '';

            // Try live legacy count first, fall back to no comparison.
            // Some PG tables are populated from multiple legacy tables
            // (e.g. sales_invoices ← TSI1 + TSIX1), so the map value
            // can be a string or an array of strings.
            $legacyTable = $legacyMap[$table] ?? null;
            if ($legacyTable !== null && $this->legacyAvailable) {
                try {
                    $tables = is_array($legacyTable) ? $legacyTable : [$legacyTable];
                    $legacyCount = 0;
                    foreach ($tables as $lt) {
                        $legacyCount += DB::connection('legacy')->table($lt)->count();
                    }
                    $source = ' (live)';
                } catch (\Throwable $e) {
                    // Table might not exist — skip
                }
            }

            if ($legacyCount !== null) {
                $status = $pgCount === $legacyCount ? 'OK' : 'MISMATCH';
            } else {
                $status = '-';
            }

            if ($status === 'MISMATCH') {
                $this->issueCount++;
            }

            $rows[] = [
                $table,
                number_format($pgCount),
                $legacyCount !== null ? number_format($legacyCount).$source : '-',
                $status,
            ];
        }

        $this->table(['Table', 'PG Count', 'Legacy Count', 'Status'], $rows);

        if (! $this->legacyAvailable) {
            $this->warn('Legacy DB unavailable — row counts cannot be validated. Connect to legacy DB for accurate comparison.');
        }
    }

    // ──────────────────────────────────────────────
    // 2. Encoding (U+FFFD replacement character scan)
    // ──────────────────────────────────────────────

    private function checkEncoding(): void
    {
        $this->info('=== 2. Replacement Character Scan (U+FFFD) ===');

        $scans = [
            'items' => ['description', 'short_description'],
            'suppliers' => ['name', 'address_street', 'address_other'],
            'customers' => ['name', 'company', 'address_1', 'address_2'],
            'salesmen' => ['name'],
        ];

        $fffd = chr(0xEF).chr(0xBF).chr(0xBD); // U+FFFD in UTF-8
        $rows = [];

        foreach ($scans as $table => $columns) {
            foreach ($columns as $column) {
                $hits = DB::table($table)
                    ->whereRaw("{$column} LIKE '%' || chr(65533) || '%'")
                    ->select(['id', 'code', $column])
                    ->limit(50)
                    ->get();

                foreach ($hits as $hit) {
                    $rows[] = [$table, $column, $hit->id, $hit->code, mb_substr($hit->{$column}, 0, 80)];
                }
            }
        }

        if (empty($rows)) {
            $this->info('No replacement characters found.');
        } else {
            $this->issueCount += count($rows);
            $this->warn(count($rows).' row(s) contain U+FFFD:');
            $this->table(['Table', 'Column', 'ID', 'Legacy Code', 'Value (truncated)'], $rows);
        }
    }

    // ──────────────────────────────────────────────
    // 3. Unresolved Foreign Keys
    // ──────────────────────────────────────────────

    private function checkForeignKeys(): void
    {
        $this->info('=== 3. Unresolved Foreign Keys ===');

        $checks = [
            ['items', 'department_id IS NULL', null, ['id', 'code']],
            ['items', 'department_id IS NOT NULL AND classification_id IS NULL', 'Items with department but no classification', ['id', 'code']],
            ['sales_invoices', 'customer_id IS NULL AND company IS NOT NULL', null, ['id', 'company']],
            ['order_slips', 'customer_id IS NULL AND company IS NOT NULL', null, ['id', 'company']],
            ['stock_receivings', 'supplier_id IS NULL', 'Stock receivings with no supplier', ['id']],
            ['damage_memos', 'supplier_id IS NULL', 'Damage memos with no supplier', ['id']],
            ['servicing_orders', 'supplier_id IS NULL', 'Servicing orders with no supplier', ['id']],
            ['purchase_orders', 'supplier_id IS NULL', 'Purchase orders with no supplier', ['id']],
            ['credit_memos', 'customer_id IS NULL AND company IS NOT NULL', null, ['id', 'company']],
            ['pickup_authorities', 'customer_id IS NULL AND company IS NOT NULL', null, ['id', 'company']],
            ['payment_remittances', 'created_by IS NULL', 'Payment remittances with no created_by', ['id']],
        ];

        $totalIssues = 0;

        foreach ($checks as [$table, $where, $label, $columns]) {
            $count = DB::table($table)->whereRaw($where)->count();
            $label = $label ?? "{$table} where {$where}";

            if ($count > 0) {
                $totalIssues += $count;
                $this->warn("{$label}: {$count} row(s)");

                $sample = DB::table($table)
                    ->whereRaw($where)
                    ->select($columns)
                    ->limit(10)
                    ->get()
                    ->map(fn ($r) => (array) $r)
                    ->toArray();

                $this->table($columns, $sample);
            } else {
                $this->info("{$label}: 0 (OK)");
            }
        }

        // Line items with no item resolved
        $itemFkChecks = [
            ['sales_invoice_items', 'sales_invoice_id'],
            ['order_slip_items', 'order_slip_id'],
            ['credit_memo_items', 'credit_memo_id'],
            ['damage_memo_items', 'damage_memo_id'],
            ['debit_memo_items', 'debit_memo_id'],
            ['purchase_order_items', 'purchase_order_id'],
            ['physical_inventory_items', 'physical_inventory_id'],
            ['location_transfer_items', 'location_transfer_id'],
            ['transfer_in_items', 'transfer_in_id'],
            ['transfer_out_items', 'transfer_out_id'],
            ['pickup_authority_items', 'pickup_authority_id'],
        ];

        foreach ($itemFkChecks as [$table, $headerCol]) {
            $count = DB::table($table)
                ->whereNull('item_id')
                ->whereNotNull('item_description')
                ->count();

            if ($count > 0) {
                $totalIssues += $count;
                $this->warn("{$table} with no item_id resolved: {$count} row(s)");
            } else {
                $this->info("{$table} unresolved item_id: 0 (OK)");
            }
        }

        // Pickup-authority ↔ credit-memo link coverage (informational, not an
        // error — most credit memos legitimately have no originating PA).
        $cmLinked = DB::table('credit_memos')->whereNotNull('pickup_authority_id')->count();
        $cmTotal = DB::table('credit_memos')->count();
        $paWithCm = DB::table('pickup_authorities')
            ->whereExists(fn ($q) => $q->selectRaw('1')->from('credit_memos')
                ->whereColumn('credit_memos.pickup_authority_id', 'pickup_authorities.id'))
            ->count();
        $this->info("credit_memos linked to a pickup authority: {$cmLinked} / {$cmTotal}");
        $this->info("pickup_authorities with at least one credit memo: {$paWithCm}");

        $this->issueCount += $totalIssues;

        if ($totalIssues === 0) {
            $this->info('All foreign keys resolved.');
        }
    }

    // ──────────────────────────────────────────────
    // 4. Orphaned Detail Rows
    // ──────────────────────────────────────────────

    private function checkOrphans(): void
    {
        $this->info('=== 4. Orphaned Detail Rows ===');

        $checks = [
            ['sales_invoice_items', 'sales_invoice_id', 'sales_invoices', 'id'],
            ['order_slip_items', 'order_slip_id', 'order_slips', 'id'],
            ['credit_memo_items', 'credit_memo_id', 'credit_memos', 'id'],
            ['dispatch_clearing_items', 'dispatch_clearing_id', 'dispatch_clearings', 'id'],
            ['warehouse_manifest_documents', 'warehouse_manifest_id', 'warehouse_manifests', 'id'],
            ['stock_receiving_items', 'stock_receiving_id', 'stock_receivings', 'id'],
            ['stock_receiving_batches', 'stock_receiving_id', 'stock_receivings', 'id'],
            ['ar_ledger_items', 'ar_ledger_id', 'ar_ledgers', 'id'],
            ['ar_payment_items', 'ar_payment_id', 'ar_payments', 'id'],
            ['scan_invoice_return_items', 'scan_invoice_return_id', 'scan_invoice_returns', 'id'],
            ['van_loading_lines', 'van_loading_id', 'van_loadings', 'id'],
            ['van_loading_returns', 'van_loading_id', 'van_loadings', 'id'],
            ['pickup_authority_items', 'pickup_authority_id', 'pickup_authorities', 'id'],
            ['payment_remittance_items', 'payment_remittance_id', 'payment_remittances', 'id'],
            ['cash_denominations', 'payment_remittance_id', 'payment_remittances', 'id'],
            ['damage_memo_items', 'damage_memo_id', 'damage_memos', 'id'],
            ['damage_memo_details', 'damage_memo_id', 'damage_memos', 'id'],
            ['servicing_order_lines', 'servicing_order_id', 'servicing_orders', 'id'],
            ['purchase_order_items', 'purchase_order_id', 'purchase_orders', 'id'],
            ['physical_inventory_items', 'physical_inventory_id', 'physical_inventories', 'id'],
            ['location_transfer_items', 'location_transfer_id', 'location_transfers', 'id'],
            ['transfer_in_items', 'transfer_in_id', 'transfer_ins', 'id'],
            ['transfer_out_items', 'transfer_out_id', 'transfer_outs', 'id'],
            ['misc_stock_in_items', 'misc_stock_in_id', 'misc_stock_ins', 'id'],
            ['misc_stock_out_items', 'misc_stock_out_id', 'misc_stock_outs', 'id'],
        ];

        $allOk = true;

        foreach ($checks as [$detail, $fk, $header, $pk]) {
            $count = DB::table($detail)
                ->leftJoin($header, "{$header}.{$pk}", '=', "{$detail}.{$fk}")
                ->whereNull("{$header}.{$pk}")
                ->count();

            if ($count > 0) {
                $allOk = false;
                $this->issueCount++;
                $this->warn("{$detail}: {$count} orphaned row(s) (no matching {$header})");
            } else {
                $this->info("{$detail}: 0 orphans (OK)");
            }
        }

        if ($allOk) {
            $this->info('No orphaned detail rows.');
        }
    }

    // ──────────────────────────────────────────────
    // 5. Date Sanity
    // ──────────────────────────────────────────────

    private function checkDates(): void
    {
        $this->info('=== 5. Date Sanity ===');

        $checks = [
            ['sales_invoices', 'doc_date', 'id'],
            ['order_slips', 'os_date', 'id'],
            ['credit_memos', 'cm_date', 'id'],
            ['stock_receivings', 'rr_date', 'id'],
            ['payment_remittances', 'pr_date', 'id'],
            ['damage_memos', 'doc_date', 'id'],
            ['servicing_orders', 'dm_date', 'id'],
            ['purchase_orders', 'doc_date', 'id'],
            ['physical_inventories', 'doc_date', 'id'],
            ['location_transfers', 'doc_date', 'id'],
            ['transfer_ins', 'doc_date', 'id'],
            ['transfer_outs', 'doc_date', 'id'],
            ['pickup_authorities', 'doc_date', 'id'],
        ];

        $rows = [];

        foreach ($checks as [$table, $dateCol, $docNoCol]) {
            // Dates before 1990
            $old = DB::table($table)
                ->whereNotNull($dateCol)
                ->where($dateCol, '<', '1990-01-01')
                ->select(['id', $dateCol])
                ->limit(20)
                ->get();

            foreach ($old as $r) {
                $rows[] = [$table, $r->id, $r->{$docNoCol}, $r->{$dateCol}, 'Before 1990'];
            }

            // Dates more than 1 year in the future
            $future = DB::table($table)
                ->whereNotNull($dateCol)
                ->whereRaw("{$dateCol} > CURRENT_DATE + INTERVAL '1 year'")
                ->select(['id', $dateCol])
                ->limit(20)
                ->get();

            foreach ($future as $r) {
                $rows[] = [$table, $r->id, $r->{$docNoCol}, $r->{$dateCol}, 'Future (>1yr)'];
            }
        }

        if (empty($rows)) {
            $this->info('All dates within expected range.');
        } else {
            $this->issueCount += count($rows);
            $this->warn(count($rows).' suspicious date(s):');
            $this->table(['Table', 'ID', 'Doc No', 'Date', 'Issue'], $rows);
        }
    }

    // ──────────────────────────────────────────────
    // 6. Financial Spot-Checks
    // ──────────────────────────────────────────────

    private function checkFinancials(): void
    {
        $this->info('=== 6. Financial Spot-Checks ===');

        $pgTotals = [
            ['sales_invoices', 'si_amount'],
            ['credit_memos', 'cm_amount'],
            ['stock_receivings', 'rr_amount'],
            ['payment_remittances', 'pr_amount'],
            ['purchase_orders', 'po_amount'],
            ['damage_memos', 'dm_amount'],
            ['servicing_orders', 'dm_amount'],
            ['pickup_authorities', 'cm_amount'],
        ];

        $rows = [];

        foreach ($pgTotals as [$table, $col]) {
            $result = DB::table($table)->selectRaw("SUM({$col}) as total, COUNT(*) as cnt")->first();
            $pgTotal = $result->total ?? 0;
            $pgCount = $result->cnt;

            $legacyTotal = null;
            $legacyCount = null;

            if ($this->legacyAvailable) {
                // Each entry is [table, col] or an array of [table, col] pairs
                // for PG tables populated from multiple legacy sources.
                $legacyMap = [
                    'sales_invoices' => [['TSI1', 'SIAMT'], ['TSIX1', 'SIAMT']],
                    'credit_memos' => ['TCM1', 'CMAMT'],
                    'stock_receivings' => ['TRR1', 'RRAMT'],
                    'payment_remittances' => ['TPRX1', 'PRAMT'],
                    'purchase_orders' => ['TPO1', 'POAMT'],
                    'damage_memos' => ['TDM1', 'DMAMT'],
                    'servicing_orders' => ['TDMS1', 'DMAMT'],
                    'pickup_authorities' => ['TCMA1', 'CMAMT'],
                ];

                if (isset($legacyMap[$table])) {
                    try {
                        $entries = $legacyMap[$table];
                        // Normalize: single ['TSI1', 'SIAMT'] → [['TSI1', 'SIAMT']]
                        if (is_string($entries[0])) {
                            $entries = [$entries];
                        }
                        $legacyTotal = 0;
                        $legacyCount = 0;
                        foreach ($entries as [$lt, $lc]) {
                            $lr = DB::connection('legacy')
                                ->table($lt)
                                ->selectRaw("SUM({$lc}) as total, COUNT(*) as cnt")
                                ->first();
                            $legacyTotal += (float) ($lr->total ?? 0);
                            $legacyCount += $lr->cnt;
                        }
                    } catch (\Throwable $e) {
                        $legacyTotal = 'ERROR';
                    }
                }
            }

            $status = '-';
            if ($legacyTotal !== null && $legacyTotal !== 'ERROR') {
                $diff = abs((float) $pgTotal - (float) $legacyTotal);
                $status = $diff < 0.01 ? 'OK' : 'MISMATCH';
                if ($status === 'MISMATCH') {
                    $this->issueCount++;
                }
            }

            $rows[] = [
                $table,
                number_format((float) $pgTotal, 2),
                $pgCount,
                $legacyTotal !== null ? ($legacyTotal === 'ERROR' ? 'ERROR' : number_format((float) $legacyTotal, 2)) : '-',
                $legacyCount ?? '-',
                $status,
            ];
        }

        $this->table(['Table', 'PG Total', 'PG Rows', 'Legacy Total', 'Legacy Rows', 'Status'], $rows);

        if (! $this->legacyAvailable) {
            $this->warn('Legacy DB unavailable. Compare PG totals manually against SQL Server.');
        }
    }

    // ──────────────────────────────────────────────
    // Helpers
    // ──────────────────────────────────────────────

    private function testLegacyConnection(): bool
    {
        try {
            DB::connection('legacy')->getPdo();
            $this->info('Legacy SQL Server connection: available');

            return true;
        } catch (\Throwable $e) {
            $this->warn('Legacy SQL Server connection: unavailable ('.$e->getMessage().')');

            return false;
        }
    }
}
