<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Phase 2.4 — Normalize branch_code + branch_description to branch_id FK.
 *
 * 5 tables, 10 columns (branch_code + branch_description on each).
 * branch_location stays — it's a location descriptor, not a branch reference.
 * 7 orphan codes (72 rows) get placeholder records.
 */
return new class extends Migration
{
    private function tables(): array
    {
        return [
            'misc_stock_ins',
            'misc_stock_outs',
            'purchase_orders',
            'transfer_ins',
            'transfer_outs',
        ];
    }

    public function up(): void
    {
        // ── Step 1: create placeholder branches for orphan codes ────
        // Widen legacy_code to accommodate legacy codes longer than 3 chars
        DB::statement("ALTER TABLE branches ALTER COLUMN legacy_code TYPE varchar(15)");

        $orphans = [
            ['001', 'MEGA FISHING CORPORATION-A'],
            ['01', 'SUPPLIER-A'],
            ['18997878500123', ''],  // garbage data (1 row), but keep for FK integrity
            ['C3433', 'TRADESURE CONSUMER GOODS DISTRIBUTION'],
            ['C776', 'CDI GROCERY'],
            ['V120', 'CHASE DISTRIBUTION INC.,'],
            ['V124', 'UNITED FAMILY FOOD PHILIPPINES INC.'],
        ];

        $now = now();
        $existingCodes = DB::table('branches')
            ->whereNotNull('legacy_code')
            ->pluck('legacy_code')
            ->flip()
            ->toArray();

        foreach ($orphans as [$code, $name]) {
            if (isset($existingCodes[$code])) {
                continue;
            }
            DB::table('branches')->insert([
                'legacy_code' => $code,
                'name' => $name ?: $code,
                'created_at' => $now,
                'updated_at' => $now,
            ]);
        }

        // ── Step 2: add branch_id FK, backfill, drop old columns ────
        foreach ($this->tables() as $table) {
            Schema::table($table, function (Blueprint $blueprint) {
                $blueprint->unsignedBigInteger('branch_id')->nullable();
            });

            DB::statement("
                UPDATE {$table}
                SET branch_id = b.id
                FROM branches b
                WHERE TRIM({$table}.branch_code) = b.legacy_code
                  AND {$table}.branch_code IS NOT NULL
                  AND TRIM({$table}.branch_code) != ''
            ");

            Schema::table($table, function (Blueprint $blueprint) {
                $blueprint->foreign('branch_id')->references('id')->on('branches');
                $blueprint->index('branch_id');
                $blueprint->dropColumn(['branch_code', 'branch_description']);
            });
        }
    }

    public function down(): void
    {
        foreach (array_reverse($this->tables()) as $table) {
            Schema::table($table, function (Blueprint $blueprint) {
                $blueprint->dropForeign(['branch_id']);
                $blueprint->dropIndex(['branch_id']);
            });

            Schema::table($table, function (Blueprint $blueprint) {
                $blueprint->string('branch_code', 15)->nullable();
                $blueprint->string('branch_description', 40)->nullable();
            });

            DB::statement("
                UPDATE {$table}
                SET branch_code = b.legacy_code,
                    branch_description = b.name
                FROM branches b
                WHERE {$table}.branch_id = b.id
            ");

            Schema::table($table, function (Blueprint $blueprint) {
                $blueprint->dropColumn('branch_id');
            });
        }

        DB::table('branches')
            ->whereIn('legacy_code', ['001', '01', '18997878500123', 'C3433', 'C776', 'V120', 'V124'])
            ->delete();
    }
};
