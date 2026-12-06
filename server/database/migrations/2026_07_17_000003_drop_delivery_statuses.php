<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Drop the delivery-status concept.
 *
 * The delivery_statuses lookup (SCANNING/PRINTED/RELEASED/… for picklists,
 * OPEN/UNDER/FULL/… for PO receiving) was FK'd onto 10 header tables by
 * 2026_04_08_000015, but read by no application code. Its one meaningful axis —
 * the picklist scan pipeline — has been folded into doc_status
 * (2026_07_17_000002), and the PO receiving indicator it drove is replaced by a
 * derived qty-outstanding check. Everything remaining is ETL-fill-only with no
 * reader, so the column and lookup go.
 *
 * scan_van_invoices was one of the original 10 but is already dropped
 * (2026_07_17_000001), leaving 9 tables here.
 *
 * Not reversible with data: the per-row delivery values are unrecoverable once
 * the column is gone (they only ever came from legacy DELSTAT via ETL). down()
 * restores the structure — the lookup table, its 11 rows, and nullable FKs — so
 * a rollback leaves a schema-valid but value-less axis. Re-run the ETL to
 * repopulate from legacy.
 */
return new class extends Migration
{
    private const TABLES = [
        'order_slips',
        'picklists',
        'purchase_orders',
        'sales_invoices',
        'stock_receivings',
        'van_loadings',
        'warehouse_manifest_documents',
        'sales_invoice_archives',
        'scan_invoice_pending_items',
    ];

    public function up(): void
    {
        foreach (self::TABLES as $table) {
            Schema::table($table, function (Blueprint $t) {
                // Drops the FK constraint, its index, and the column.
                $t->dropConstrainedForeignId('delivery_status_id');
            });
        }

        Schema::dropIfExists('delivery_statuses');
    }

    public function down(): void
    {
        Schema::create('delivery_statuses', function (Blueprint $table) {
            $table->id();
            $table->string('name', 20)->unique();
            $table->smallInteger('display_order');
            $table->timestamps();
        });

        $now = now();
        $statuses = [
            ['name' => 'SCANNING',   'display_order' => 10],
            ['name' => 'PRINTED',    'display_order' => 20],
            ['name' => 'RELEASED',   'display_order' => 30],
            ['name' => 'IN-TRANSIT', 'display_order' => 40],
            ['name' => 'PARTIALRCM', 'display_order' => 50],
            ['name' => 'CANCELLED',  'display_order' => 60],
            ['name' => 'OPEN',       'display_order' => 70],
            ['name' => 'UNDER',      'display_order' => 80],
            ['name' => 'FULL',       'display_order' => 90],
            ['name' => 'OVER',       'display_order' => 100],
            ['name' => 'CLOSED',     'display_order' => 110],
        ];
        Schema::disableForeignKeyConstraints();
        DB::table('delivery_statuses')->insert(array_map(
            fn ($s) => $s + ['created_at' => $now, 'updated_at' => $now],
            $statuses,
        ));
        Schema::enableForeignKeyConstraints();

        foreach (self::TABLES as $table) {
            Schema::table($table, function (Blueprint $t) {
                // Values are not restored — see the class docblock.
                $t->foreignId('delivery_status_id')->nullable()->constrained('delivery_statuses')->nullOnDelete();
            });
        }
    }
};
