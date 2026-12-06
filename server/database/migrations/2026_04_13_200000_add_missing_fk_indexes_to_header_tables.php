<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * Add missing FK indexes on header and master data tables.
 *
 * PostgreSQL does not auto-create indexes on FK columns. The Phase 2
 * normalization migrations (salesman, supplier, branch, customer_group,
 * route) properly added indexes, but the original CREATE TABLE migrations
 * for customer_id, customer_type_id, and items FK columns did not.
 *
 * Also covers warehouse_manifest_documents.warehouse_manifest_id which
 * was missing from the earlier item-table index migration.
 */
return new class extends Migration
{
    private array $indexes = [
        // ── High-volume transaction headers (customer_id) ──
        'order_slips' => 'customer_id',
        'sales_invoices' => 'customer_id',
        'credit_memos' => 'customer_id',
        'picklists' => 'customer_id',
        'scan_van_invoices' => 'customer_id',
        'scan_invoice_returns' => 'customer_id',
        'pickup_authorities' => 'customer_id',
        'credit_notes' => 'customer_id',
        'sales_invoice_archives' => 'customer_id',

        // ── Master data (customers) ──
        'customers' => 'customer_type_id',

        // ── Master data (items) ──
        'items_supplier' => 'supplier_id',
        'items_department' => 'department_id',
        'items_classification' => 'classification_id',
        'items_category' => 'category_id',
        'items_sub_category' => 'sub_category_id',

        // ── Parent FK on document sub-table ──
        'warehouse_manifest_documents' => 'warehouse_manifest_id',
    ];

    public function up(): void
    {
        foreach ($this->indexes as $key => $column) {
            $table = str_starts_with($key, 'items_') ? 'items' : $key;
            $indexName = "{$table}_{$column}_index";

            if (! $this->indexExists($table, $indexName)) {
                DB::statement("CREATE INDEX {$indexName} ON {$table} ({$column})");
            }
        }
    }

    public function down(): void
    {
        foreach ($this->indexes as $key => $column) {
            $table = str_starts_with($key, 'items_') ? 'items' : $key;
            $indexName = "{$table}_{$column}_index";

            if ($this->indexExists($table, $indexName)) {
                DB::statement("DROP INDEX {$indexName}");
            }
        }
    }

    private function indexExists(string $table, string $indexName): bool
    {
        return (bool) DB::selectOne(
            'SELECT 1 FROM pg_indexes WHERE tablename = ? AND indexname = ?',
            [$table, $indexName],
        );
    }
};
