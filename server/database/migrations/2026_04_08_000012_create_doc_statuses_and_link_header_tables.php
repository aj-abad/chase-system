<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Phase 1.4 — doc_status FK normalization.
     *
     * Replaces the per-table `doc_status varchar(10)` column on every header
     * table with a normalized `doc_status_id` FK to a new `doc_statuses`
     * lookup table. See the plan memory for the rationale (pivot from
     * per-doc enums to a single lookup table).
     *
     * Tables that currently have a `doc_status` column but never use it
     * (credit_notes, scan_invoice_pending_items, warehouse_manifest_documents)
     * still get the FK and stay null — schema-uniform but no data to backfill.
     */
    public function up(): void
    {
        // ── 1. Create the lookup table ──
        Schema::create('doc_statuses', function (Blueprint $table) {
            $table->id();
            $table->string('name', 20)->unique();
            $table->smallInteger('display_order');
            $table->timestamps();
        });

        // ── 2. Seed the 10 observed status values in workflow order ──
        // display_order in increments of 10 leaves room for future inserts.
        $now = now();
        $statuses = [
            ['name' => 'OPEN',      'display_order' => 10],
            ['name' => 'SCANNING',  'display_order' => 20],
            ['name' => 'PENDING',   'display_order' => 30],
            ['name' => 'RELEASED',  'display_order' => 40],
            ['name' => 'LOADING',   'display_order' => 50],
            ['name' => 'PRINTED',   'display_order' => 60],
            ['name' => 'POSTED',    'display_order' => 70],
            ['name' => 'CLEARED',   'display_order' => 80],
            ['name' => 'RETURNED',  'display_order' => 90],
            ['name' => 'CANCELLED', 'display_order' => 100],
        ];
        DB::table('doc_statuses')->insert(array_map(
            fn($s) => $s + ['created_at' => $now, 'updated_at' => $now],
            $statuses,
        ));

        // ── 3. Convert every table with a doc_status column ──
        $tables = [
            'ar_ledgers',
            'cashier_deposits',
            'cashier_switchings',
            'credit_memos',
            'credit_notes',
            'damage_memos',
            'debit_memos',
            'location_transfers',
            'misc_stock_ins',
            'misc_stock_outs',
            'order_slips',
            'payment_remittances',
            'physical_inventories',
            'picklists',
            'pickup_authorities',
            'purchase_orders',
            'sales_invoice_archives',
            'sales_invoices',
            'scan_invoice_pending_items',
            'scan_invoice_returns',
            'scan_van_invoices',
            'stock_adjustments',
            'stock_receivings',
            'transfer_ins',
            'transfer_outs',
            'warehouse_manifest_documents',
        ];

        foreach ($tables as $table) {
            // Add the FK column nullable (not all rows have a status)
            Schema::table($table, function (Blueprint $t) {
                $t->foreignId('doc_status_id')
                    ->nullable()
                    ->after('id')
                    ->constrained('doc_statuses')
                    ->nullOnDelete();
            });

            // Backfill from the existing doc_status text column
            DB::statement(<<<SQL
                UPDATE $table
                SET doc_status_id = ds.id
                FROM doc_statuses ds
                WHERE $table.doc_status = ds.name
SQL);

            // Drop the old text column
            Schema::table($table, function (Blueprint $t) {
                $t->dropColumn('doc_status');
            });

            // Index for filter/sort queries (~16 controllers query by status)
            Schema::table($table, function (Blueprint $t) {
                $t->index('doc_status_id');
            });
        }
    }

    public function down(): void
    {
        $tables = [
            'ar_ledgers', 'cashier_deposits', 'cashier_switchings',
            'credit_memos', 'credit_notes', 'damage_memos', 'debit_memos',
            'location_transfers', 'misc_stock_ins', 'misc_stock_outs',
            'order_slips', 'payment_remittances', 'physical_inventories',
            'picklists', 'pickup_authorities', 'purchase_orders',
            'sales_invoice_archives', 'sales_invoices',
            'scan_invoice_pending_items', 'scan_invoice_returns',
            'scan_van_invoices', 'stock_adjustments', 'stock_receivings',
            'transfer_ins', 'transfer_outs', 'warehouse_manifest_documents',
        ];

        foreach ($tables as $table) {
            // pickup_authorities was originally varchar(15); everyone else is varchar(10)
            $length = $table === 'pickup_authorities' ? 15 : 10;

            Schema::table($table, function (Blueprint $t) use ($length) {
                $t->dropIndex(['doc_status_id']);
                $t->string('doc_status', $length)->nullable()->after('id');
            });

            DB::statement(<<<SQL
                UPDATE $table
                SET doc_status = ds.name
                FROM doc_statuses ds
                WHERE $table.doc_status_id = ds.id
SQL);

            Schema::table($table, function (Blueprint $t) {
                $t->dropConstrainedForeignId('doc_status_id');
            });
        }

        Schema::dropIfExists('doc_statuses');
    }
};
