<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    private array $tables = [
        'ar_ledgers',
        'ar_payments',
        'credit_memos',
        'credit_notes',
        'damage_memos',
        'debit_memos',
        'dispatch_clearings',
        'location_transfers',
        'misc_stock_ins',
        'misc_stock_outs',
        'order_slips',
        'payment_remittances',
        'physical_inventories',
        'pickup_authorities',
        'purchase_orders',
        'sales_invoices',
        'scan_invoice_outstandings',
        'scan_invoice_pending_items',
        'scan_invoice_returns',
        'scan_van_invoices',
        'stock_adjustments',
        'stock_receivings',
        'transfer_ins',
        'transfer_outs',
        'warehouse_manifest_documents',
        'warehouse_manifests',
    ];

    public function up(): void
    {
        foreach ($this->tables as $table) {
            DB::statement("ALTER TABLE \"{$table}\" ALTER COLUMN legacy_doc_no DROP NOT NULL");
        }
    }

    public function down(): void
    {
        foreach ($this->tables as $table) {
            DB::statement("ALTER TABLE \"{$table}\" ALTER COLUMN legacy_doc_no SET NOT NULL");
        }
    }
};
