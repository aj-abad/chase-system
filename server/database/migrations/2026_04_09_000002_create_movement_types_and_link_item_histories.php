<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Phase 1.8 (deferred) — item_histories.transaction_type → movement_type_id FK.
     *
     * Pre-flight (2026-04-09) found 13 distinct numeric codes in
     * `item_histories.transaction_type`, totalling ~5.6M rows. Each code
     * maps 1:1 to a transaction document type (the `transaction_description`
     * column carries a human-readable label per row that confirms this).
     *
     * Lookup table chosen over native enum because:
     *   - The code→description mapping is meaningful metadata worth storing
     *   - New movement types could be introduced as the system grows
     *   - Consistent with the status-lookup architectural rule (1.4/1.6/1.7)
     *
     * The table is named `movement_types` (not `transaction_types`) to avoid
     * collision with the S/D/R `transaction_type_kind` enum from Phase 1.8a,
     * and because these codes represent inventory movement categories.
     *
     * Numbering convention from the legacy system:
     *   200-series = warehouse movements
     *   300-series = van / field movements
     *
     * Code | Count     | Description               | Sign | Document
     * -----+-----------+---------------------------+------+-----------------
     *  202 |   172,869 | Stock Receiving            | +    | Stock Receiving
     *  203 |    52,617 | Return to Supplier         | -    | Damage/Debit Memo
     *  206 | 4,480,376 | Sales Invoice              | -    | Sales Invoice
     *  207 |   724,186 | Customer Return            | +    | Credit Memo
     *  209 |    32,514 | Transfer In                | +    | Transfer In
     *  210 |    12,168 | Transfer Out               | -    | Transfer Out
     *  211 |     7,061 | Location Transfer          | -    | Location Transfer
     *  212 |    85,678 | Physical Inventory Variance| ±    | Physical Inventory
     *  217 |        12 | Truck Sales Invoice        | +    | Scan Van Invoice (retired?)
     *  220 |       568 | Misc. Receiving            | +    | Misc Stock In
     *  229 |        17 | Misc. Receiving (unposted) | -    | Misc Stock In (voided?)
     *  307 |    21,441 | Salesman Return            | +    | Scan Invoice Return
     *  310 |       505 | Misc. Stock Out            | -    | Misc Stock Out
     */
    public function up(): void
    {
        // ── 1. Create the lookup table ──
        Schema::create('movement_types', function (Blueprint $table) {
            $table->id();
            $table->string('code', 10)->unique();
            $table->string('name', 40);
            $table->string('default_sign', 1)->nullable()->comment('Expected inventory sign: + or -');
            $table->smallInteger('display_order');
            $table->timestamps();
        });

        $now = now();
        $types = [
            ['code' => '202', 'name' => 'Stock Receiving',              'default_sign' => '+', 'display_order' => 10],
            ['code' => '203', 'name' => 'Return to Supplier',           'default_sign' => '-', 'display_order' => 20],
            ['code' => '206', 'name' => 'Sales Invoice',                'default_sign' => '-', 'display_order' => 30],
            ['code' => '207', 'name' => 'Customer Return',              'default_sign' => '+', 'display_order' => 40],
            ['code' => '209', 'name' => 'Transfer In',                  'default_sign' => '+', 'display_order' => 50],
            ['code' => '210', 'name' => 'Transfer Out',                 'default_sign' => '-', 'display_order' => 60],
            ['code' => '211', 'name' => 'Location Transfer',            'default_sign' => '-', 'display_order' => 70],
            ['code' => '212', 'name' => 'Physical Inventory Variance',  'default_sign' => null, 'display_order' => 80],
            ['code' => '217', 'name' => 'Truck Sales Invoice',          'default_sign' => '+', 'display_order' => 90],
            ['code' => '220', 'name' => 'Misc. Receiving',              'default_sign' => '+', 'display_order' => 100],
            ['code' => '229', 'name' => 'Misc. Receiving (Unposted)',   'default_sign' => '-', 'display_order' => 110],
            ['code' => '307', 'name' => 'Salesman Return',              'default_sign' => '+', 'display_order' => 120],
            ['code' => '310', 'name' => 'Misc. Stock Out',              'default_sign' => '-', 'display_order' => 130],
        ];
        DB::table('movement_types')->insert(array_map(
            fn ($t) => $t + ['created_at' => $now, 'updated_at' => $now],
            $types,
        ));

        // ── 2. Add FK column on item_histories ──
        Schema::table('item_histories', function (Blueprint $table) {
            $table->foreignId('movement_type_id')
                ->nullable()
                ->after('transaction_type')
                ->constrained('movement_types')
                ->nullOnDelete();
        });

        // ── 3. Backfill from existing transaction_type codes ──
        DB::statement(<<<'SQL'
            UPDATE item_histories
            SET movement_type_id = mt.id
            FROM movement_types mt
            WHERE item_histories.transaction_type = mt.code
        SQL);

        // ── 4. Drop old column + add index ──
        Schema::table('item_histories', function (Blueprint $table) {
            $table->dropColumn('transaction_type');
        });

        Schema::table('item_histories', function (Blueprint $table) {
            $table->index('movement_type_id');
        });
    }

    public function down(): void
    {
        Schema::table('item_histories', function (Blueprint $table) {
            $table->dropIndex(['movement_type_id']);
            $table->string('transaction_type', 10)->nullable()->after('id');
        });

        DB::statement(<<<'SQL'
            UPDATE item_histories
            SET transaction_type = mt.code
            FROM movement_types mt
            WHERE item_histories.movement_type_id = mt.id
        SQL);

        Schema::table('item_histories', function (Blueprint $table) {
            $table->dropConstrainedForeignId('movement_type_id');
        });

        Schema::dropIfExists('movement_types');
    }
};
