<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Phase 2.2 — Normalize supplier_code / supplier_name to supplier_id FK.
 *
 * 1. Insert placeholder suppliers for 5 orphan codes found in line-item data.
 * 2. Add supplier_id FK on 22 tables that only had supplier_code, backfill, drop.
 * 3. Backfill NULL supplier_id on 4 header tables, then drop supplier_name.
 * 4. Drop supplier_name on physical_inventories (also gets supplier_id from step 2).
 */
return new class extends Migration
{
    /**
     * Tables that need a new supplier_id FK column (currently only have supplier_code).
     */
    private function lineItemTables(): array
    {
        return [
            'credit_memo_items',
            'damage_memo_items',
            'debit_memo_details',
            'debit_memo_items',
            'location_transfer_items',
            'misc_stock_in_items',
            'misc_stock_out_items',
            'order_slip_items',
            'physical_inventory_items',
            'pickup_authority_items',
            'purchase_order_items',
            'sales_invoice_item_extensions',
            'sales_invoice_items',
            'scan_invoice_outstandings',
            'scan_invoice_return_items',
            'scan_van_invoice_items',
            'stock_receiving_items',
            'transfer_in_items',
            'transfer_out_items',
            'van_loading_lines',
            'warehouse_manifest_line_items',
        ];
    }

    /**
     * Tables that already have supplier_id but also carry a denormalized supplier_name to drop.
     */
    private function headerTablesWithName(): array
    {
        return [
            'damage_memos',
            'debit_memos',
            'purchase_orders',
            'stock_receivings',
        ];
    }

    public function up(): void
    {
        // ── Step 1: create placeholder suppliers for orphan codes ────
        $orphans = [
            ['001', 'MEGA FISHING CORPORATION-A'],
            ['011', 'MONDELEZ PHILIPPINES-B'],
            ['015', 'MONDELEZ PHILIPPINES'],
            ['ALL', 'ALL SUPPLIER'],
            ['V54', 'V54'],
        ];

        $now = now();
        $existingCodes = DB::table('suppliers')
            ->whereNotNull('legacy_code')
            ->pluck('legacy_code')
            ->flip()
            ->toArray();

        foreach ($orphans as [$code, $name]) {
            if (isset($existingCodes[$code])) {
                continue;
            }
            DB::table('suppliers')->insert([
                'legacy_code' => $code,
                'name' => $name,
                'status' => 'INACTIVE',
                'created_at' => $now,
                'updated_at' => $now,
            ]);
            $existingCodes[$code] = true;
        }

        // ── Step 2: add supplier_id FK on line-item tables ──────────
        foreach ($this->lineItemTables() as $table) {
            Schema::table($table, function (Blueprint $blueprint) {
                $blueprint->unsignedBigInteger('supplier_id')->nullable();
            });

            DB::statement("
                UPDATE {$table}
                SET supplier_id = s.id
                FROM suppliers s
                WHERE TRIM({$table}.supplier_code) = s.legacy_code
                  AND {$table}.supplier_code IS NOT NULL
                  AND TRIM({$table}.supplier_code) != ''
            ");

            Schema::table($table, function (Blueprint $blueprint) {
                $blueprint->foreign('supplier_id')->references('id')->on('suppliers');
                $blueprint->index('supplier_id');
                $blueprint->dropColumn('supplier_code');
            });
        }

        // ── Step 3: physical_inventories (has both supplier_code + supplier_name, no supplier_id) ──
        Schema::table('physical_inventories', function (Blueprint $blueprint) {
            $blueprint->unsignedBigInteger('supplier_id')->nullable();
        });

        DB::statement("
            UPDATE physical_inventories
            SET supplier_id = s.id
            FROM suppliers s
            WHERE TRIM(physical_inventories.supplier_code) = s.legacy_code
              AND physical_inventories.supplier_code IS NOT NULL
              AND TRIM(physical_inventories.supplier_code) != ''
        ");

        Schema::table('physical_inventories', function (Blueprint $blueprint) {
            $blueprint->foreign('supplier_id')->references('id')->on('suppliers');
            $blueprint->index('supplier_id');
            $blueprint->dropColumn(['supplier_code', 'supplier_name']);
        });

        // ── Step 4: backfill NULL supplier_id on headers, then drop supplier_name ──
        // Try matching by supplier_name → suppliers.name for rows with NULL supplier_id
        foreach ($this->headerTablesWithName() as $table) {
            DB::statement("
                UPDATE {$table}
                SET supplier_id = s.id
                FROM suppliers s
                WHERE {$table}.supplier_id IS NULL
                  AND {$table}.supplier_name IS NOT NULL
                  AND TRIM({$table}.supplier_name) = s.name
            ");

            Schema::table($table, function (Blueprint $blueprint) {
                $blueprint->dropColumn('supplier_name');
            });
        }
    }

    public function down(): void
    {
        // Restore supplier_name on header tables
        foreach ($this->headerTablesWithName() as $table) {
            Schema::table($table, function (Blueprint $blueprint) {
                $blueprint->string('supplier_name', 50)->nullable();
            });

            DB::statement("
                UPDATE {$table}
                SET supplier_name = s.name
                FROM suppliers s
                WHERE {$table}.supplier_id = s.id
            ");
        }

        // Restore physical_inventories
        Schema::table('physical_inventories', function (Blueprint $blueprint) {
            $blueprint->dropForeign(['supplier_id']);
            $blueprint->dropIndex(['supplier_id']);
            $blueprint->dropColumn('supplier_id');
            $blueprint->string('supplier_code', 6)->nullable();
            $blueprint->string('supplier_name', 50)->nullable();
        });

        // Restore supplier_code on line-item tables
        foreach ($this->lineItemTables() as $table) {
            Schema::table($table, function (Blueprint $blueprint) {
                $blueprint->dropForeign(['supplier_id']);
                $blueprint->dropIndex(['supplier_id']);
            });

            Schema::table($table, function (Blueprint $blueprint) {
                $blueprint->string('supplier_code', 15)->nullable();
            });

            DB::statement("
                UPDATE {$table}
                SET supplier_code = s.legacy_code
                FROM suppliers s
                WHERE {$table}.supplier_id = s.id
            ");

            Schema::table($table, function (Blueprint $blueprint) {
                $blueprint->dropColumn('supplier_id');
            });
        }

        // Remove placeholder suppliers
        DB::table('suppliers')->whereIn('legacy_code', ['001', '011', '015', 'ALL', 'V54'])
            ->where('status', 'INACTIVE')
            ->delete();
    }
};
