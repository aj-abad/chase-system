<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Phase 2.3 — Normalize salesman_code (+ salesman/salesman_desc/salesman_name)
 *             to salesman_id FK. Schema-only; never touches the legacy DB.
 *
 * The salesman master (active SALESMAN + archived SALESMAN@) is imported by
 * EtlSalesmen, which owns all legacy access. This migration only:
 * 1. Creates placeholder records for orphan codes not present in `salesmen`.
 * 2. Adds salesman_id FK on 23 tables, backfills from salesman_code, drops old columns.
 * 3. Drops denormalized name columns (salesman, salesman_desc, salesman_name).
 */
return new class extends Migration
{
    /**
     * Tables that have salesman_code → gets salesman_id FK.
     * Some also carry denormalized name columns to drop.
     */
    private function columnMap(): array
    {
        return [
            // [table, code_column, extra_columns_to_drop]
            ['ar_ledger_items', 'salesman_code', []],
            ['credit_memo_items', 'salesman_code', ['salesman_desc']],
            ['credit_memos', 'salesman_code', []],
            ['order_slip_items', 'salesman_code', []],
            ['order_slips', 'salesman_code', []],
            ['payment_remittances', 'salesman_code', []], // salesman_name kept as snapshot (defined in create)
            ['picklist_lines', 'salesman_code', ['salesman_name']],
            ['picklist_scan_items', 'salesman_code', []],
            ['picklists', 'salesman_code', []],
            ['pickup_authorities', 'salesman_code', []],
            ['sales_invoice_archives', 'salesman_code', []],
            ['sales_invoice_items', 'salesman_code', ['salesman_desc']],
            ['sales_invoices', 'salesman_code', []],
            ['scan_invoice_outstandings', 'salesman_code', []],
            ['scan_invoice_pending_items', 'salesman_code', ['salesman']], // salesman = name column
            ['scan_invoice_returns', 'salesman_code', []],
            ['scan_van_invoice_items', 'salesman_code', []],
            ['scan_van_invoices', 'salesman_code', ['salesman']], // salesman = empty column
            ['van_loading_lines', 'salesman_code', []],
            ['van_loading_returns', 'salesman_code', []],
            ['van_loadings', 'salesman_code', ['salesman_name']],
            ['warehouse_manifest_documents', 'salesman_code', []],
            ['warehouse_manifest_line_items', 'salesman_code', ['salesman_desc']],
        ];
    }

    public function up(): void
    {
        $now = now();

        // The salesman master is loaded by EtlSalesmen; read whatever codes are
        // already present in PG. Anything missing is backfilled as a placeholder
        // below so the salesman_id backfill stays lossless.
        $existingCodes = DB::table('salesmen')
            ->whereNotNull('legacy_code')
            ->pluck('legacy_code')
            ->flip()
            ->toArray();

        // ── Step 1: create placeholders for orphan codes not in `salesmen` ──
        $orphanCodes = $this->findOrphanCodes($existingCodes);

        foreach ($orphanCodes as $code) {
            DB::table('salesmen')->insert([
                'legacy_code' => $code,
                'name' => $code,
                'created_at' => $now,
                'updated_at' => $now,
            ]);

            $existingCodes[$code] = true;
        }

        // ── Step 2: add salesman_id FK, backfill, drop old columns ──
        foreach ($this->columnMap() as [$table, $codeCol, $extraDrops]) {
            Schema::table($table, function (Blueprint $blueprint) {
                $blueprint->unsignedBigInteger('salesman_id')->nullable();
            });

            DB::statement("
                UPDATE {$table}
                SET salesman_id = s.id
                FROM salesmen s
                WHERE TRIM({$table}.\"{$codeCol}\") = s.legacy_code
                  AND {$table}.\"{$codeCol}\" IS NOT NULL
                  AND TRIM({$table}.\"{$codeCol}\") != ''
            ");

            Schema::table($table, function (Blueprint $blueprint) use ($codeCol, $extraDrops) {
                $blueprint->foreign('salesman_id')->references('id')->on('salesmen');
                $blueprint->index('salesman_id');
                $blueprint->dropColumn(array_merge([$codeCol], $extraDrops));
            });
        }
    }

    public function down(): void
    {
        foreach (array_reverse($this->columnMap()) as [$table, $codeCol, $extraDrops]) {
            Schema::table($table, function (Blueprint $blueprint) {
                $blueprint->dropForeign(['salesman_id']);
                $blueprint->dropIndex(['salesman_id']);
            });

            Schema::table($table, function (Blueprint $blueprint) use ($codeCol, $extraDrops) {
                $blueprint->string($codeCol, 20)->nullable();
                foreach ($extraDrops as $col) {
                    $blueprint->string($col, 30)->nullable();
                }
            });

            DB::statement("
                UPDATE {$table}
                SET \"{$codeCol}\" = s.legacy_code
                FROM salesmen s
                WHERE {$table}.salesman_id = s.id
            ");

            Schema::table($table, function (Blueprint $blueprint) {
                $blueprint->dropColumn('salesman_id');
            });
        }

        // Salesman rows (active, archived, placeholder) are owned by EtlSalesmen,
        // not this migration — rollback leaves the master table untouched.
    }

    private function findOrphanCodes(array $existingCodes): array
    {
        $tables = [];
        foreach ($this->columnMap() as [$table, $codeCol, $_]) {
            $tables[] = [$table, $codeCol];
        }

        $parts = [];
        foreach ($tables as [$t, $c]) {
            $parts[] = "SELECT DISTINCT TRIM(\"{$c}\") AS val FROM {$t} WHERE \"{$c}\" IS NOT NULL AND TRIM(\"{$c}\") != ''";
        }

        $sql = 'SELECT DISTINCT val FROM ('.implode(' UNION ALL ', $parts).') sub ORDER BY val';
        $allCodes = DB::select($sql);

        $orphans = [];
        foreach ($allCodes as $row) {
            if (! isset($existingCodes[$row->val])) {
                $orphans[] = $row->val;
            }
        }

        return $orphans;
    }
};
