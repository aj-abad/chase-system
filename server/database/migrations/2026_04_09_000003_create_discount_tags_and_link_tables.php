<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Phase 1.8 (deferred) — disc_tag / discount_tag → discount_tag_id FK.
     *
     * Pre-flight found the same legacy domain (MSSQL DISCTAG) stored under
     * two column names across 10 PG tables:
     *   - `disc_tag` on 6 tables (sales_invoice_archives, sales_invoice_item_extensions,
     *     scan_invoice_outstandings, scan_van_invoice_items, van_loading_lines,
     *     van_loading_returns)
     *   - `discount_tag` on 4 tables (sales_invoice_items, sales_invoices,
     *     warehouse_manifest_documents, warehouse_manifest_line_items)
     *
     * 3 distinct values: 0, 1, 2 (plus nulls/blanks). Exact business meaning
     * TBD (SME confirmed disc_tag and discount_tag are the same domain).
     *
     * Lookup table chosen over native enum for future extendability per user
     * direction. Named `discount_tags` with a uniform FK `discount_tag_id`.
     * The naming inconsistency (disc_tag vs discount_tag) disappears.
     *
     * No controllers filter/sort/display this column. No frontend references.
     */
    public function up(): void
    {
        // ── 1. Create the lookup table ──
        Schema::create('discount_tags', function (Blueprint $table) {
            $table->id();
            $table->string('name', 20)->unique();
            $table->smallInteger('display_order');
            $table->timestamps();
        });

        $now = now();
        $tags = [
            ['name' => '0', 'display_order' => 10],
            ['name' => '1', 'display_order' => 20],
            ['name' => '2', 'display_order' => 30],
        ];
        DB::table('discount_tags')->insert(array_map(
            fn ($t) => $t + ['created_at' => $now, 'updated_at' => $now],
            $tags,
        ));

        // ── 2. Add FK, backfill, drop old column, index — per table ──
        // Map of table => old column name (to handle the naming inconsistency).
        $tables = [
            'sales_invoice_archives'       => 'disc_tag',
            'sales_invoice_item_extensions' => 'disc_tag',
            'scan_invoice_outstandings'    => 'disc_tag',
            'scan_van_invoice_items'       => 'disc_tag',
            'van_loading_lines'            => 'disc_tag',
            'van_loading_returns'          => 'disc_tag',
            'sales_invoice_items'          => 'discount_tag',
            'sales_invoices'               => 'discount_tag',
            'warehouse_manifest_documents' => 'discount_tag',
            'warehouse_manifest_line_items' => 'discount_tag',
        ];

        foreach ($tables as $table => $oldColumn) {
            Schema::table($table, function (Blueprint $t) {
                $t->foreignId('discount_tag_id')
                    ->nullable()
                    ->after('id')
                    ->constrained('discount_tags')
                    ->nullOnDelete();
            });

            DB::statement(<<<SQL
                UPDATE $table
                SET discount_tag_id = dt.id
                FROM discount_tags dt
                WHERE $table.$oldColumn = dt.name
            SQL);

            Schema::table($table, function (Blueprint $t) use ($oldColumn) {
                $t->dropColumn($oldColumn);
            });

            Schema::table($table, function (Blueprint $t) {
                $t->index('discount_tag_id');
            });
        }
    }

    public function down(): void
    {
        $tables = [
            'sales_invoice_archives'       => 'disc_tag',
            'sales_invoice_item_extensions' => 'disc_tag',
            'scan_invoice_outstandings'    => 'disc_tag',
            'scan_van_invoice_items'       => 'disc_tag',
            'van_loading_lines'            => 'disc_tag',
            'van_loading_returns'          => 'disc_tag',
            'sales_invoice_items'          => 'discount_tag',
            'sales_invoices'               => 'discount_tag',
            'warehouse_manifest_documents' => 'discount_tag',
            'warehouse_manifest_line_items' => 'discount_tag',
        ];

        foreach ($tables as $table => $oldColumn) {
            Schema::table($table, function (Blueprint $t) use ($oldColumn) {
                $t->dropIndex(['discount_tag_id']);
                $t->string($oldColumn, 10)->nullable()->after('id');
            });

            DB::statement(<<<SQL
                UPDATE $table
                SET $oldColumn = dt.name
                FROM discount_tags dt
                WHERE $table.discount_tag_id = dt.id
            SQL);

            Schema::table($table, function (Blueprint $t) {
                $t->dropConstrainedForeignId('discount_tag_id');
            });
        }

        Schema::dropIfExists('discount_tags');
    }
};
