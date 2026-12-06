<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Phase 1.7 — delivery_status FK normalization (lookup table approach).
     *
     * Same shape as 1.4 doc_status and 1.6 pay_status. Per the
     * status-lookup-table rule (see feedback_status_lookup_tables.md).
     *
     * Pre-flight (2026-04-08) found 10 PG tables across two naming conventions:
     *   - `delivery_status` (varchar 20) on 7 tables
     *   - `del_status` (varchar 10) on 3 tables — sales_invoice_archives,
     *     scan_invoice_pending_items, scan_van_invoices
     *
     * 11 distinct values across 3 disjoint workflow domains (single shared
     * lookup table per user direction):
     *   - Picklist/SI: SCANNING → PRINTED → RELEASED, IN-TRANSIT, PARTIALRCM, CANCELLED
     *   - PO/RR receiving: OPEN → UNDER → FULL → OVER → CLOSED
     *
     * The FK column is `delivery_status_id` uniformly on all 10 tables
     * regardless of source column name — no separate rename step needed.
     *
     * Drift fix: StockReceivingPostService previously wrote 'COMPLETE' and
     * 'PARTIAL' which don't exist in legacy data. Updated alongside this
     * migration to write 'FULL' and 'UNDER' instead.
     */
    public function up(): void
    {
        Schema::create('delivery_statuses', function (Blueprint $table) {
            $table->id();
            $table->string('name', 20)->unique();
            $table->smallInteger('display_order');
            $table->timestamps();
        });

        $now = now();
        $statuses = [
            // Picklist / SI delivery flow
            ['name' => 'SCANNING',   'display_order' => 10],
            ['name' => 'PRINTED',    'display_order' => 20],
            ['name' => 'RELEASED',   'display_order' => 30],
            ['name' => 'IN-TRANSIT', 'display_order' => 40],
            ['name' => 'PARTIALRCM', 'display_order' => 50],
            ['name' => 'CANCELLED',  'display_order' => 60],
            // PO / RR receiving flow
            ['name' => 'OPEN',       'display_order' => 70],
            ['name' => 'UNDER',      'display_order' => 80],
            ['name' => 'FULL',       'display_order' => 90],
            ['name' => 'OVER',       'display_order' => 100],
            ['name' => 'CLOSED',     'display_order' => 110],
        ];
        DB::table('delivery_statuses')->insert(array_map(
            fn ($s) => $s + ['created_at' => $now, 'updated_at' => $now],
            $statuses,
        ));

        // (table => source_column_name) — most use `delivery_status`,
        // three legacy variants use `del_status`
        $tables = [
            'order_slips'                  => 'delivery_status',
            'picklists'                    => 'delivery_status',
            'purchase_orders'              => 'delivery_status',
            'sales_invoices'               => 'delivery_status',
            'stock_receivings'             => 'delivery_status',
            'van_loadings'                 => 'delivery_status',
            'warehouse_manifest_documents' => 'delivery_status',
            'sales_invoice_archives'       => 'del_status',
            'scan_invoice_pending_items'   => 'del_status',
            'scan_van_invoices'            => 'del_status',
        ];

        foreach ($tables as $table => $sourceCol) {
            Schema::table($table, function (Blueprint $t) {
                $t->foreignId('delivery_status_id')
                    ->nullable()
                    ->after('id')
                    ->constrained('delivery_statuses')
                    ->nullOnDelete();
            });

            DB::statement(<<<SQL
                UPDATE $table
                SET delivery_status_id = ds.id
                FROM delivery_statuses ds
                WHERE $table.$sourceCol = ds.name
SQL);

            Schema::table($table, function (Blueprint $t) use ($sourceCol) {
                $t->dropColumn($sourceCol);
            });

            Schema::table($table, function (Blueprint $t) {
                $t->index('delivery_status_id');
            });
        }
    }

    public function down(): void
    {
        $tables = [
            'order_slips'                  => ['delivery_status', 20],
            'picklists'                    => ['delivery_status', 20],
            'purchase_orders'              => ['delivery_status', 20],
            'sales_invoices'               => ['delivery_status', 20],
            'stock_receivings'             => ['delivery_status', 20],
            'van_loadings'                 => ['delivery_status', 20],
            'warehouse_manifest_documents' => ['delivery_status', 20],
            'sales_invoice_archives'       => ['del_status', 10],
            'scan_invoice_pending_items'   => ['del_status', 10],
            'scan_van_invoices'            => ['del_status', 10],
        ];

        foreach ($tables as $table => [$col, $length]) {
            Schema::table($table, function (Blueprint $t) use ($col, $length) {
                $t->dropIndex(['delivery_status_id']);
                $t->string($col, $length)->nullable()->after('id');
            });

            DB::statement(<<<SQL
                UPDATE $table
                SET $col = ds.name
                FROM delivery_statuses ds
                WHERE $table.delivery_status_id = ds.id
SQL);

            Schema::table($table, function (Blueprint $t) {
                $t->dropConstrainedForeignId('delivery_status_id');
            });
        }

        Schema::dropIfExists('delivery_statuses');
    }
};
