<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * Add missing parent FK indexes on high-volume item tables.
 *
 * These tables were loaded via ETL without indexes on their parent FK columns,
 * causing full sequential scans (500ms+) on every detail page load.
 */
return new class extends Migration
{
    private array $indexes = [
        'order_slip_items' => 'order_slip_id',
        'sales_invoice_items' => 'sales_invoice_id',
        'warehouse_manifest_line_items' => 'wrr_no',
        'picklist_scan_items' => 'picklist_id',
        'dispatch_clearing_items' => 'dispatch_clearing_id',
    ];

    public function up(): void
    {
        foreach ($this->indexes as $table => $column) {
            $indexName = "{$table}_{$column}_index";

            if (! $this->indexExists($table, $indexName)) {
                DB::statement("CREATE INDEX {$indexName} ON {$table} ({$column})");
            }
        }
    }

    public function down(): void
    {
        foreach ($this->indexes as $table => $column) {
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
