<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Phase 2.6 — Normalize customer_group varchar to customer_group_id FK.
 *
 * 11 tables carry a denormalized customer_group string. The master table
 * (customer_groups) has only 6 rows, but 74 additional codes appear in
 * transaction data (subdivisions like PMS1/PMS2, person names, route codes).
 * All get placeholder records for FK integrity.
 */
return new class extends Migration
{
    private function tables(): array
    {
        return [
            'credit_memos',
            'order_slips',
            'picklists',
            'pickup_authorities',
            'sales_invoice_archives',
            'sales_invoices',
            'scan_invoice_pending_items',
            'scan_invoice_returns',
            'scan_van_invoices',
            'van_loadings',
            'warehouse_manifest_documents',
        ];
    }

    public function up(): void
    {
        $now = now();

        // ── Step 1: create placeholders for orphan codes ────────────
        $existingCodes = DB::table('customer_groups')
            ->whereNotNull('legacy_code')
            ->pluck('legacy_code')
            ->flip()
            ->toArray();

        $parts = [];
        foreach ($this->tables() as $table) {
            $parts[] = "SELECT DISTINCT TRIM(customer_group) AS val FROM {$table} WHERE customer_group IS NOT NULL AND TRIM(customer_group) != ''";
        }
        $allCodes = DB::select('SELECT DISTINCT val FROM ('.implode(' UNION ALL ', $parts).') sub ORDER BY val');

        foreach ($allCodes as $row) {
            if (! isset($existingCodes[$row->val])) {
                DB::table('customer_groups')->insert([
                    'legacy_code' => $row->val,
                    'name' => $row->val,
                    'created_at' => $now,
                    'updated_at' => $now,
                ]);
                $existingCodes[$row->val] = true;
            }
        }

        // ── Step 2: add FK, backfill, drop ──────────────────────────
        foreach ($this->tables() as $table) {
            Schema::table($table, function (Blueprint $blueprint) {
                $blueprint->unsignedBigInteger('customer_group_id')->nullable();
            });

            DB::statement("
                UPDATE {$table}
                SET customer_group_id = cg.id
                FROM customer_groups cg
                WHERE TRIM({$table}.customer_group) = cg.legacy_code
                  AND {$table}.customer_group IS NOT NULL
                  AND TRIM({$table}.customer_group) != ''
            ");

            Schema::table($table, function (Blueprint $blueprint) {
                $blueprint->foreign('customer_group_id')->references('id')->on('customer_groups');
                $blueprint->index('customer_group_id');
                $blueprint->dropColumn('customer_group');
            });
        }
    }

    public function down(): void
    {
        foreach (array_reverse($this->tables()) as $table) {
            Schema::table($table, function (Blueprint $blueprint) {
                $blueprint->dropForeign(['customer_group_id']);
                $blueprint->dropIndex(['customer_group_id']);
            });

            Schema::table($table, function (Blueprint $blueprint) {
                $blueprint->string('customer_group', 20)->nullable();
            });

            DB::statement("
                UPDATE {$table}
                SET customer_group = cg.legacy_code
                FROM customer_groups cg
                WHERE {$table}.customer_group_id = cg.id
            ");

            Schema::table($table, function (Blueprint $blueprint) {
                $blueprint->dropColumn('customer_group_id');
            });
        }

        // Remove placeholder groups (keep original 6)
        DB::table('customer_groups')->where('id', '>', 6)->delete();
    }
};
