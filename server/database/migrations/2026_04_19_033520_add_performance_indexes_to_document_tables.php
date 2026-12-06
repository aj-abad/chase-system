<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public $withinTransaction = false;

    /**
     * @var array<int, array{0: string, 1: string}>
     */
    private array $indexes = [
        ['sales_invoices', 'os_number'],
        ['warehouse_manifest_documents', 'os_number'],
        ['order_slip_items', 'item_id'],
        ['order_slip_items', 'salesman_id'],
        ['sales_invoice_items', 'item_id'],
        ['sales_invoice_items', 'salesman_id'],
        ['warehouse_manifest_line_items', 'item_id'],
        ['warehouse_manifest_line_items', 'salesman_id'],
        ['scan_invoice_outstandings', 'item_id'],
        ['stock_receiving_batches', 'stock_receiving_id'],
        ['stock_receiving_batches', 'item_id'],
        ['sales_invoice_item_extensions', 'sales_invoice_item_id'],
        ['credit_memos', 'salesman_id'],
        ['payment_remittances', 'salesman_id'],
    ];

    public function up(): void
    {
        foreach ($this->indexes as [$table, $column]) {
            $name = "{$table}_{$column}_index";
            DB::statement("CREATE INDEX CONCURRENTLY IF NOT EXISTS \"{$name}\" ON \"{$table}\" (\"{$column}\")");
        }
    }

    public function down(): void
    {
        foreach ($this->indexes as [$table, $column]) {
            $name = "{$table}_{$column}_index";
            DB::statement("DROP INDEX CONCURRENTLY IF EXISTS \"{$name}\"");
        }
    }
};
