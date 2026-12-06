<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // t6_doc → van_delivery_doc
        foreach (['sales_invoices', 'order_slips', 'credit_memos', 'warehouse_manifest_documents', 'vehicles'] as $table) {
            Schema::table($table, function (Blueprint $table) {
                $table->renameColumn('t6_doc', 'van_delivery_doc');
            });
        }

        // discount_a → discount_additional
        foreach (['sales_invoice_items', 'order_slip_items', 'credit_memo_items', 'warehouse_manifest_line_items'] as $table) {
            Schema::table($table, function (Blueprint $table) {
                $table->renameColumn('discount_a', 'discount_additional');
            });
        }

        // NOTE: stock_receiving_items (discount_a→discount_additional and
        // p_tag→process_tag) is folded directly into its create migration,
        // so it is intentionally omitted from this cross-cutting rename.

        // p_tag → process_tag
        foreach (['sales_invoice_items', 'order_slip_items', 'credit_memo_items', 'warehouse_manifest_line_items', 'ar_ledger_items'] as $table) {
            Schema::table($table, function (Blueprint $table) {
                $table->renameColumn('p_tag', 'process_tag');
            });
        }
    }

    public function down(): void
    {
        foreach (['sales_invoices', 'order_slips', 'credit_memos', 'warehouse_manifest_documents', 'vehicles'] as $table) {
            Schema::table($table, function (Blueprint $table) {
                $table->renameColumn('van_delivery_doc', 't6_doc');
            });
        }

        foreach (['sales_invoice_items', 'order_slip_items', 'credit_memo_items', 'warehouse_manifest_line_items'] as $table) {
            Schema::table($table, function (Blueprint $table) {
                $table->renameColumn('discount_additional', 'discount_a');
            });
        }

        foreach (['sales_invoice_items', 'order_slip_items', 'credit_memo_items', 'warehouse_manifest_line_items', 'ar_ledger_items'] as $table) {
            Schema::table($table, function (Blueprint $table) {
                $table->renameColumn('process_tag', 'p_tag');
            });
        }
    }
};
