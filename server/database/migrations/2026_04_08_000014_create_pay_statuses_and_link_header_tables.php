<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Phase 1.6 — pay_status FK normalization (lookup table approach).
     *
     * Same shape as 1.4 doc_status — per the architectural rule that all
     * status-related domains use a lookup table + FK rather than a native
     * Postgres enum (see feedback_status_lookup_tables.md).
     *
     * Pre-flight (2026-04-08) found 17 PG tables with `pay_status` and 4
     * distinct values across two workflow domains:
     *   - Sales/AR: UNPAID → PAID
     *   - Memo:     UNCLAIMED → CLAIMED
     *
     * One shared lookup table holds both. Controllers continue to enforce
     * per-table workflow validity (the FK doesn't constrain that).
     */
    public function up(): void
    {
        Schema::create('pay_statuses', function (Blueprint $table) {
            $table->id();
            $table->string('name', 20)->unique();
            $table->smallInteger('display_order');
            $table->timestamps();
        });

        $now = now();
        $statuses = [
            ['name' => 'UNPAID',    'display_order' => 10],
            ['name' => 'UNCLAIMED', 'display_order' => 20],
            ['name' => 'PAID',      'display_order' => 30],
            ['name' => 'CLAIMED',   'display_order' => 40],
        ];
        DB::table('pay_statuses')->insert(array_map(
            fn ($s) => $s + ['created_at' => $now, 'updated_at' => $now],
            $statuses,
        ));

        $tables = [
            'ar_ledger_items',
            'credit_memos',
            'credit_notes',
            'damage_memos',
            'debit_memos',
            'order_slips',
            'picklists',
            'pickup_authorities',
            'purchase_orders',
            'sales_invoice_archives',
            'sales_invoices',
            'scan_invoice_pending_items',
            'scan_invoice_returns',
            'scan_van_invoices',
            'stock_receivings',
            'van_loadings',
            'warehouse_manifest_documents',
        ];

        foreach ($tables as $table) {
            Schema::table($table, function (Blueprint $t) {
                $t->foreignId('pay_status_id')
                    ->nullable()
                    ->after('id')
                    ->constrained('pay_statuses')
                    ->nullOnDelete();
            });

            DB::statement(<<<SQL
                UPDATE $table
                SET pay_status_id = ps.id
                FROM pay_statuses ps
                WHERE $table.pay_status = ps.name
SQL);

            Schema::table($table, function (Blueprint $t) {
                $t->dropColumn('pay_status');
            });

            Schema::table($table, function (Blueprint $t) {
                $t->index('pay_status_id');
            });
        }
    }

    public function down(): void
    {
        $tables = [
            'ar_ledger_items', 'credit_memos', 'credit_notes', 'damage_memos',
            'debit_memos', 'order_slips', 'picklists', 'pickup_authorities',
            'purchase_orders', 'sales_invoice_archives', 'sales_invoices',
            'scan_invoice_pending_items', 'scan_invoice_returns',
            'scan_van_invoices', 'stock_receivings', 'van_loadings',
            'warehouse_manifest_documents',
        ];

        foreach ($tables as $table) {
            Schema::table($table, function (Blueprint $t) {
                $t->dropIndex(['pay_status_id']);
                $t->string('pay_status', 10)->nullable()->after('id');
            });

            DB::statement(<<<SQL
                UPDATE $table
                SET pay_status = ps.name
                FROM pay_statuses ps
                WHERE $table.pay_status_id = ps.id
SQL);

            Schema::table($table, function (Blueprint $t) {
                $t->dropConstrainedForeignId('pay_status_id');
            });
        }

        Schema::dropIfExists('pay_statuses');
    }
};
