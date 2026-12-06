<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    // Postgres requires a new enum value to be committed before it can be
    // cast to — so this migration does nothing except extend the enum, and
    // the column conversions live in the following migration.
    // (from 2026_04_08_000004_extend_location_kind_enum — applies to the
    //  whole consolidated migration so the location_kind 'BAD ORDER' value
    //  added below is committed before later blocks cast to it.)
    public $withinTransaction = false;

    /** @var array<string, string> table => current column type (from 2026_04_09_000004_convert_process_tag_to_is_processed) */
    private array $smallintTables = [
        'ar_ledger_items',
        'credit_memo_items',
        'order_slip_items',
        'sales_invoice_items',
        'stock_receiving_items',
        'warehouse_manifest_line_items',
    ];

    private array $booleanTables = [
        'damage_memo_items',
        'debit_memo_details',
        'debit_memo_items',
        'location_transfer_items',
        'misc_stock_in_items',
        'misc_stock_out_items',
        'payment_remittance_items',
        'physical_inventory_items',
        'pickup_authority_items',
        'purchase_order_items',
        'sales_invoice_item_extensions',
        'scan_invoice_outstandings',
        'scan_invoice_return_items',
        'transfer_in_items',
        'transfer_out_items',
    ];

    private array $varcharTables = [
        'picklist_lines',
        'picklist_scan_items',
    ];

    /** Tables carrying the `tag` column (from 2026_04_09_000005_convert_tag_to_enum). */
    private array $tagTables = [
        'credit_memo_items',
        'damage_memo_items',
        'debit_memo_details',
        'debit_memo_items',
        'departments',
        'discounts',
        'items',
        'location_transfer_items',
        'misc_stock_in_items',
        'misc_stock_out_items',
        'order_slip_items',
        'payment_remittance_items',
        'physical_inventory_items',
        'picklist_lines',
        'picklist_scan_items',
        'pickup_authority_items',
        'purchase_order_items',
        'sales_invoice_item_extensions',
        'sales_invoice_items',
        'scan_invoice_outstandings',
        'scan_invoice_pending_items',
        'scan_invoice_return_items',
        'scan_van_invoice_items',
        'scan_van_invoices',
        'stock_receiving_items',
        'transfer_in_items',
        'transfer_out_items',
        'van_loading_lines',
        'van_loading_returns',
        'vehicles',
        'warehouse_manifest_line_items',
    ];

    public function up(): void
    {
        // ── from 2026_04_08_000001_constrain_order_slip_location_to_enum ──
        DB::statement("ALTER TABLE order_slips ADD CONSTRAINT order_slips_location_check CHECK (location IN ('STOCKROOM', 'SELLING AREA'))");
        DB::statement("ALTER TABLE order_slip_items ADD CONSTRAINT order_slip_items_location_check CHECK (location IN ('STOCKROOM', 'SELLING AREA'))");

        // ── from 2026_04_08_000002_convert_order_slip_location_to_enum ──
        // Drop the CHECK constraints added in 2026_04_08_000001 — the new
        // enum type enforces the same restriction at the type level.
        DB::statement('ALTER TABLE order_slips DROP CONSTRAINT IF EXISTS order_slips_location_check');
        DB::statement('ALTER TABLE order_slip_items DROP CONSTRAINT IF EXISTS order_slip_items_location_check');

        // Native PostgreSQL enum. Shared across every table that has a
        // `location` column — see Phase 1 plan.
        DB::statement("CREATE TYPE location_kind AS ENUM ('STOCKROOM', 'SELLING AREA')");

        DB::statement('ALTER TABLE order_slips ALTER COLUMN location TYPE location_kind USING location::location_kind');
        DB::statement('ALTER TABLE order_slip_items ALTER COLUMN location TYPE location_kind USING location::location_kind');

        // ── from 2026_04_08_000003_constrain_remaining_locations_to_enum ──
        // Table groupings derived from a pre-flight distinct scan of live data.
        // Tables holding BAD ORDER rows (credit/damage/pickup returns, etc.)
        // need the extended constraint; everything else is STOCKROOM/SELLING AREA.
        $standard = [
            'sales_invoices',
            'sales_invoice_items',
            'sales_invoice_item_extensions',
            'scan_van_invoices',
            'warehouse_manifest_line_items',
            'transfer_ins',
            'transfer_outs',
            'stock_receivings',
            'stock_receiving_items',
            'debit_memos',
            'debit_memo_items',
            'debit_memo_details',
            'misc_stock_ins',
            'misc_stock_outs',
            'purchase_orders',
            'stock_adjustments',
        ];

        $withBadOrder = [
            'credit_memos',
            'credit_memo_items',
            'damage_memos',
            'damage_memo_items',
            'pickup_authorities',
            'pickup_authority_items',
            'scan_invoice_returns',
            'physical_inventories',
        ];

        foreach ($standard as $table) {
            DB::statement("ALTER TABLE {$table} ADD CONSTRAINT {$table}_location_check CHECK (location IN ('STOCKROOM', 'SELLING AREA'))");
        }

        foreach ($withBadOrder as $table) {
            DB::statement("ALTER TABLE {$table} ADD CONSTRAINT {$table}_location_check CHECK (location IN ('STOCKROOM', 'SELLING AREA', 'BAD ORDER'))");
        }

        // ── from 2026_04_08_000004_extend_location_kind_enum ──
        DB::statement("ALTER TYPE location_kind ADD VALUE IF NOT EXISTS 'BAD ORDER'");

        // ── from 2026_04_08_000005_convert_remaining_locations_to_enum ──
        // Drop the CHECK constraints added in 2026_04_08_000003 — the enum
        // type now enforces the same restrictions at the type level.
        $all = [
            'sales_invoices',
            'sales_invoice_items',
            'sales_invoice_item_extensions',
            'pickup_authorities',
            'pickup_authority_items',
            'scan_invoice_returns',
            'scan_van_invoices',
            'warehouse_manifest_line_items',
            'transfer_ins',
            'transfer_outs',
            'stock_receivings',
            'stock_receiving_items',
            'damage_memos',
            'damage_memo_items',
            'debit_memos',
            'debit_memo_items',
            'debit_memo_details',
            'misc_stock_ins',
            'misc_stock_outs',
            'physical_inventories',
            'purchase_orders',
            'stock_adjustments',
            'credit_memos',
            'credit_memo_items',
        ];

        foreach ($all as $table) {
            DB::statement("ALTER TABLE {$table} DROP CONSTRAINT IF EXISTS {$table}_location_check");
        }

        foreach ($all as $table) {
            DB::statement("ALTER TABLE {$table} ALTER COLUMN location TYPE location_kind USING location::location_kind");
        }

        // ── from 2026_04_08_000006_constrain_leftover_locations_to_enum ──
        // Pre-flight against live data:
        //   - All non-NULL values are STOCKROOM / SELLING AREA, except
        //     scan_invoice_return_items which also contains BAD ORDER.
        //   - picklist_scan_items, stock_adjustment_items, van_loadings,
        //     van_loading_lines, van_loading_returns are empty tables.
        //   - dispatch_clearings, scan_invoice_pending_items, and
        //     warehouse_manifest_documents are 100% NULL.
        $standard = [
            'dispatch_clearings',
            'misc_stock_in_items',
            'misc_stock_out_items',
            'picklist_scan_items',
            'sales_invoice_archives',
            'scan_invoice_outstandings',
            'scan_invoice_pending_items',
            'scan_van_invoice_items',
            'stock_adjustment_items',
            'transfer_in_items',
            'transfer_out_items',
            'van_loading_lines',
            'van_loading_returns',
            'van_loadings',
            'warehouse_manifest_documents',
        ];

        foreach ($standard as $table) {
            DB::statement("ALTER TABLE {$table} ADD CONSTRAINT {$table}_location_check CHECK (location IN ('STOCKROOM', 'SELLING AREA'))");
        }

        DB::statement("ALTER TABLE scan_invoice_return_items ADD CONSTRAINT scan_invoice_return_items_location_check CHECK (location IN ('STOCKROOM', 'SELLING AREA', 'BAD ORDER'))");

        // ── from 2026_04_08_000007_convert_leftover_locations_to_enum ──
        $all = [
            'dispatch_clearings',
            'misc_stock_in_items',
            'misc_stock_out_items',
            'picklist_scan_items',
            'sales_invoice_archives',
            'scan_invoice_outstandings',
            'scan_invoice_pending_items',
            'scan_invoice_return_items',
            'scan_van_invoice_items',
            'stock_adjustment_items',
            'transfer_in_items',
            'transfer_out_items',
            'van_loading_lines',
            'van_loading_returns',
            'van_loadings',
            'warehouse_manifest_documents',
        ];

        foreach ($all as $table) {
            DB::statement("ALTER TABLE {$table} DROP CONSTRAINT IF EXISTS {$table}_location_check");
        }

        foreach ($all as $table) {
            DB::statement("ALTER TABLE {$table} ALTER COLUMN location TYPE location_kind USING location::location_kind");
        }

        // ── from 2026_04_08_000008_convert_location_transfer_locations_to_enum ──
        // location_transfers uses from_location / to_location (warehouse
        // movement). Pre-flight against live data confirmed both columns hold
        // STOCKROOM / SELLING AREA / BAD ORDER (or NULL) — same domain as the
        // shared location_kind enum, which already includes BAD ORDER.
        DB::statement("ALTER TABLE location_transfers ADD CONSTRAINT location_transfers_from_location_check CHECK (from_location IN ('STOCKROOM', 'SELLING AREA', 'BAD ORDER'))");
        DB::statement("ALTER TABLE location_transfers ADD CONSTRAINT location_transfers_to_location_check CHECK (to_location IN ('STOCKROOM', 'SELLING AREA', 'BAD ORDER'))");

        DB::statement('ALTER TABLE location_transfers DROP CONSTRAINT location_transfers_from_location_check');
        DB::statement('ALTER TABLE location_transfers DROP CONSTRAINT location_transfers_to_location_check');

        DB::statement('ALTER TABLE location_transfers ALTER COLUMN from_location TYPE location_kind USING from_location::location_kind');
        DB::statement('ALTER TABLE location_transfers ALTER COLUMN to_location TYPE location_kind USING to_location::location_kind');

        // ── from 2026_04_08_000009_convert_uom_columns_to_enum ──
        // Native Postgres enum. The backslash literal works under the default
        // standard_conforming_strings = on (Postgres ≥ 9.1).
        DB::statement(<<<'SQL'
            CREATE TYPE uom_kind AS ENUM (
                'PC', 'CS', 'WH', 'XX',
                'PCS', '24', 'P', '+', '.PC', 'PCF', 'PPC', 'TPC', '\'
            )
        SQL);

        // ── 27 tables with `uom` ──
        $uomTables = [
            'credit_memo_items',
            'damage_memo_details',
            'damage_memo_items',
            'debit_memo_details',
            'debit_memo_items',
            'item_histories',
            'location_transfer_items',
            'misc_stock_in_items',
            'misc_stock_out_items',
            'order_slip_items',
            'physical_inventory_items',
            'picklist_scan_items',
            'pickup_authority_items',
            'purchase_order_items',
            'sales_invoice_item_extensions',
            'sales_invoice_items',
            'scan_invoice_outstandings',
            'scan_invoice_pending_items',
            'scan_invoice_return_items',
            'scan_van_invoice_items',
            'stock_adjustment_items',
            'stock_receiving_batches',
            'stock_receiving_items',
            'transfer_in_items',
            'transfer_out_items',
            'van_loading_lines',
            'warehouse_manifest_line_items',
        ];
        foreach ($uomTables as $t) {
            DB::statement("ALTER TABLE $t ALTER COLUMN uom TYPE uom_kind USING uom::uom_kind");
        }

        // ── 9 tables with `order_uom` ──
        $orderUomTables = [
            'items',
            'location_transfer_items',
            'misc_stock_in_items',
            'misc_stock_out_items',
            'purchase_order_items',
            'scan_van_invoice_items',
            'stock_receiving_items',
            'transfer_in_items',
            'transfer_out_items',
        ];
        foreach ($orderUomTables as $t) {
            DB::statement("ALTER TABLE $t ALTER COLUMN order_uom TYPE uom_kind USING order_uom::uom_kind");
        }

        // ── physical_inventory_items has both warehouse_uom and count_uom ──
        DB::statement('ALTER TABLE physical_inventory_items ALTER COLUMN warehouse_uom TYPE uom_kind USING warehouse_uom::uom_kind');
        DB::statement('ALTER TABLE physical_inventory_items ALTER COLUMN count_uom TYPE uom_kind USING count_uom::uom_kind');

        // ── in_uom / out_uom on the two scan-van/van-loading return tables ──
        // These hold returns/details from TSIXV3 — populated correctly by the
        // existing ETL, no changes needed there.
        $inOutTables = ['scan_van_invoice_items', 'van_loading_returns'];
        foreach ($inOutTables as $t) {
            DB::statement("ALTER TABLE $t ALTER COLUMN in_uom TYPE uom_kind USING in_uom::uom_kind");
            DB::statement("ALTER TABLE $t ALTER COLUMN out_uom TYPE uom_kind USING out_uom::uom_kind");
        }

        // ── empty/legacy columns kept for future-proofing ──
        DB::statement('ALTER TABLE van_loading_lines ALTER COLUMN ord_uom TYPE uom_kind USING ord_uom::uom_kind');
        DB::statement('ALTER TABLE stock_receiving_items ALTER COLUMN po_uom TYPE uom_kind USING po_uom::uom_kind');
        DB::statement('ALTER TABLE items ALTER COLUMN price_10_uom TYPE uom_kind USING price_10_uom::uom_kind');

        // ── from 2026_04_08_000010_convert_volume_weight_uom_columns_to_enum ──
        DB::statement("CREATE TYPE volume_uom_kind AS ENUM ('L', 'ML')");
        DB::statement("CREATE TYPE weight_uom_kind AS ENUM ('KG', 'G')");

        // ── volume_uom (7 tables) ──
        $volumeUomTables = [
            'credit_memos',
            'items',
            'order_slips',
            'picklist_lines',
            'picklists',
            'sales_invoices',
            'van_loadings',
        ];
        foreach ($volumeUomTables as $t) {
            DB::statement("ALTER TABLE $t ALTER COLUMN volume_uom TYPE volume_uom_kind USING volume_uom::volume_uom_kind");
        }

        // ── uom_volume (5 tables — alternate naming) ──
        $uomVolumeTables = [
            'pickup_authorities',
            'pickup_authority_items',
            'sales_invoice_archives',
            'scan_invoice_pending_items',
            'scan_van_invoices',
        ];
        foreach ($uomVolumeTables as $t) {
            DB::statement("ALTER TABLE $t ALTER COLUMN uom_volume TYPE volume_uom_kind USING uom_volume::volume_uom_kind");
        }

        // ── weight_uom (7 tables, same set as volume_uom) ──
        foreach ($volumeUomTables as $t) {
            DB::statement("ALTER TABLE $t ALTER COLUMN weight_uom TYPE weight_uom_kind USING weight_uom::weight_uom_kind");
        }

        // ── uom_weight (5 tables, same set as uom_volume) ──
        foreach ($uomVolumeTables as $t) {
            DB::statement("ALTER TABLE $t ALTER COLUMN uom_weight TYPE weight_uom_kind USING uom_weight::weight_uom_kind");
        }

        // ── from 2026_04_08_000013_convert_pay_type_to_enum ──
        // ── 1. Rename ar_ledger_items.pay_type → payment_method ──
        // Different domain. Both columns are 100% null in legacy data so the
        // rename is safe. Stays varchar; its own enum is deferred.
        Schema::table('ar_ledger_items', function (Blueprint $table) {
            $table->renameColumn('pay_type', 'payment_method');
            $table->renameColumn('pay_type_amount', 'payment_method_amount');
        });

        // ── 2. Create the enum ──
        DB::statement("CREATE TYPE pay_type_kind AS ENUM ('CASH', 'CREDIT')");

        // ── 3. Convert all 9 in-scope columns ──
        $tables = [
            'customers',                    // varchar(15) — drive-by normalization
            'order_slips',
            'picklists',
            'sales_invoice_archives',
            'sales_invoices',
            'scan_invoice_pending_items',
            'scan_van_invoices',
            'van_loadings',
            'warehouse_manifest_documents',
        ];

        foreach ($tables as $table) {
            DB::statement("ALTER TABLE $table ALTER COLUMN pay_type TYPE pay_type_kind USING pay_type::pay_type_kind");
        }

        // ── from 2026_04_08_000016_convert_transaction_type_to_enum ──
        // ── 1. Rename `tr_type` → `transaction_type` for uniformity ──
        // Two tables had the legacy abbreviated name. Both have all-S or
        // null data so the rename is safe and the enum cast will work.
        Schema::table('sales_invoice_item_extensions', function (Blueprint $table) {
            $table->renameColumn('tr_type', 'transaction_type');
        });
        Schema::table('scan_invoice_outstandings', function (Blueprint $table) {
            $table->renameColumn('tr_type', 'transaction_type');
        });

        // ── 2. Create the enum ──
        DB::statement("CREATE TYPE transaction_type_kind AS ENUM ('S', 'D', 'R')");

        // ── 3. Convert the 4 in-scope tables ──
        // Excludes item_histories, payment_remittances, customer_histories,
        // supplier_histories — see comment block above.
        $tables = [
            'sales_invoice_items',           // 4.4M 'S' rows
            'warehouse_manifest_line_items', // 3.4M 'S' rows
            'sales_invoice_item_extensions', // 188k 'S' rows (after rename)
            'scan_invoice_outstandings',     // 51k 'S' + nulls (after rename)
        ];

        foreach ($tables as $table) {
            DB::statement("ALTER TABLE $table ALTER COLUMN transaction_type TYPE transaction_type_kind USING transaction_type::transaction_type_kind");
        }

        // ── from 2026_04_08_000017_convert_return_type_to_enum ──
        DB::statement("CREATE TYPE return_type_kind AS ENUM ('B.O.', 'GOOD', 'LOOSE')");

        $tables = [
            'credit_memo_items',  // 376k GOOD, 348k B.O., 102 LOOSE
            'damage_memo_items',  // 32k GOOD, 8k B.O.
            'debit_memo_details', // 3k GOOD only
            'debit_memo_items',   // 5k GOOD only
        ];

        foreach ($tables as $table) {
            DB::statement("ALTER TABLE $table ALTER COLUMN return_type TYPE return_type_kind USING return_type::return_type_kind");
        }

        // ── from 2026_04_08_000018_convert_boolean_tag_columns ──
        // ── Smallint columns (10) — integer comparison ──
        $smallintColumns = [
            ['credit_memos',         'scan_tag'],
            ['debit_memos',          'scan_tag'],
            ['order_slips',          'scan_tag'],
            ['pickup_authorities',   'scan_tag'],
            ['sales_invoices',       'scan_tag'],
            ['scan_invoice_returns', 'scan_tag'],
            ['scan_van_invoices',    'scan_tag'],
            ['ar_ledgers',           'rs_tag'],
            ['warehouse_manifests',  'rs_tag'],
            ['warehouse_manifests',  'do_tag'],
        ];

        foreach ($smallintColumns as [$table, $column]) {
            DB::statement("ALTER TABLE $table ALTER COLUMN $column DROP DEFAULT");
            DB::statement("ALTER TABLE $table ALTER COLUMN $column TYPE boolean USING (
                CASE
                    WHEN $column IS NULL THEN NULL
                    WHEN $column = 0 THEN false
                    ELSE true
                END
            )");
        }

        // ── Varchar(2) columns (2) — string comparison ──
        $varcharColumns = [
            ['scan_invoice_pending_items', 'scan_tag'],
            ['van_loadings',               'scan_tag'],
        ];

        foreach ($varcharColumns as [$table, $column]) {
            DB::statement("ALTER TABLE $table ALTER COLUMN $column DROP DEFAULT");
            DB::statement("ALTER TABLE $table ALTER COLUMN $column TYPE boolean USING (
                CASE
                    WHEN $column IS NULL THEN NULL
                    WHEN $column IN ('1', '65') THEN true
                    WHEN $column IN ('0', '') THEN false
                    ELSE NULL
                END
            )");
        }

        // The 3 already-boolean columns (picklists.scan_tag,
        // payment_remittances.deposit_tag, payment_remittance_items.deposit_tag)
        // need no changes — pre-flight type check confirmed they're already
        // the target type.

        // ── from 2026_04_09_000001_convert_items_type_to_enum ──
        // Note: '1' is a valid enum label in Postgres — quoted strings can
        // be any character sequence. No escaping concerns here (unlike the
        // '\' / '+' values in uom_kind from 1.2).
        DB::statement("CREATE TYPE item_type_kind AS ENUM ('A', 'B', 'C', 'O', '1')");

        DB::statement('ALTER TABLE items ALTER COLUMN type TYPE item_type_kind USING type::item_type_kind');

        // ── from 2026_04_09_000004_convert_process_tag_to_is_processed ──
        // ── Smallint tables: cast via expression, then rename ──
        foreach ($this->smallintTables as $table) {
            // Add the new boolean column
            DB::statement("ALTER TABLE $table ADD COLUMN is_processed boolean NULL");
            // Backfill: > 0 is true, 0 is false, null stays null
            DB::statement("UPDATE $table SET is_processed = CASE WHEN process_tag > 0 THEN true WHEN process_tag = 0 THEN false ELSE null END");
            // Drop old column
            DB::statement("ALTER TABLE $table DROP COLUMN process_tag");
        }

        // ── Boolean tables: simple rename ──
        foreach ($this->booleanTables as $table) {
            DB::statement("ALTER TABLE $table RENAME COLUMN process_tag TO is_processed");
        }

        // ── Varchar tables: cast via expression, then rename ──
        foreach ($this->varcharTables as $table) {
            DB::statement("ALTER TABLE $table ADD COLUMN is_processed boolean NULL");
            // 'P', '1', or any non-empty non-'0' string → true; '0'/'' → false; null → null
            DB::statement("UPDATE $table SET is_processed = CASE WHEN process_tag IS NULL THEN null WHEN process_tag IN ('', '0') THEN false ELSE true END");
            DB::statement("ALTER TABLE $table DROP COLUMN process_tag");
        }

        // ── from 2026_04_09_000005_convert_tag_to_enum ──
        DB::statement("CREATE TYPE tag_kind AS ENUM ('I', 'C')");

        foreach ($this->tagTables as $table) {
            DB::statement("ALTER TABLE $table ALTER COLUMN tag TYPE tag_kind USING tag::tag_kind");
        }

        // ── from 2026_05_29_000001_convert_picklist_type_to_enum ──
        DB::statement("CREATE TYPE picklist_type_kind AS ENUM ('delivery', 'counter_sale')");

        DB::statement(<<<'SQL'
            ALTER TABLE picklists
            ALTER COLUMN picklist_type TYPE picklist_type_kind
            USING (CASE picklist_type
                WHEN 'GROUP' THEN 'delivery'
                WHEN 'MANUAL' THEN 'counter_sale'
            END)::picklist_type_kind
        SQL);

        // ── from 2026_05_29_000002_rename_si_type_to_invoicing_enum ──
        DB::statement("CREATE TYPE invoicing_kind AS ENUM ('merged', 'per_order')");

        foreach ($this->siTables() as $table) {
            DB::statement("ALTER TABLE {$table} RENAME COLUMN si_type TO invoicing");
            DB::statement(<<<SQL
                ALTER TABLE {$table}
                ALTER COLUMN invoicing TYPE invoicing_kind
                USING (CASE invoicing
                    WHEN 1 THEN 'merged'
                    WHEN 2 THEN 'per_order'
                END)::invoicing_kind
            SQL);
        }
    }

    public function down(): void
    {
        // ── from 2026_05_29_000002_rename_si_type_to_invoicing_enum ──
        foreach ($this->siTables() as $table) {
            DB::statement(<<<SQL
                ALTER TABLE {$table}
                ALTER COLUMN invoicing TYPE smallint
                USING (CASE invoicing::text
                    WHEN 'merged' THEN 1
                    WHEN 'per_order' THEN 2
                END)
            SQL);
            DB::statement("ALTER TABLE {$table} RENAME COLUMN invoicing TO si_type");
        }

        DB::statement('DROP TYPE IF EXISTS invoicing_kind');

        // ── from 2026_05_29_000001_convert_picklist_type_to_enum ──
        DB::statement(<<<'SQL'
            ALTER TABLE picklists
            ALTER COLUMN picklist_type TYPE varchar(10)
            USING (CASE picklist_type::text
                WHEN 'delivery' THEN 'GROUP'
                WHEN 'counter_sale' THEN 'MANUAL'
            END)
        SQL);

        DB::statement('DROP TYPE IF EXISTS picklist_type_kind');

        // ── from 2026_04_09_000005_convert_tag_to_enum ──
        foreach ($this->tagTables as $table) {
            // Restore to the original max length per table. The two outliers
            // (departments varchar(5), discounts varchar(20)) get their wider
            // type back; all others get varchar(1).
            $len = match ($table) {
                'departments' => 5,
                'discounts' => 20,
                default => 1,
            };
            DB::statement("ALTER TABLE $table ALTER COLUMN tag TYPE varchar($len) USING tag::text");
        }

        DB::statement('DROP TYPE IF EXISTS tag_kind');

        // ── from 2026_04_09_000004_convert_process_tag_to_is_processed ──
        // ── Smallint tables: restore ──
        foreach ($this->smallintTables as $table) {
            DB::statement("ALTER TABLE $table ADD COLUMN process_tag smallint NULL");
            DB::statement("UPDATE $table SET process_tag = CASE WHEN is_processed = true THEN 1 WHEN is_processed = false THEN 0 ELSE null END");
            DB::statement("ALTER TABLE $table DROP COLUMN is_processed");
        }

        // ── Boolean tables: rename back ──
        foreach ($this->booleanTables as $table) {
            DB::statement("ALTER TABLE $table RENAME COLUMN is_processed TO process_tag");
        }

        // ── Varchar tables: restore ──
        foreach ($this->varcharTables as $table) {
            DB::statement("ALTER TABLE $table ADD COLUMN process_tag varchar(10) NULL");
            DB::statement("UPDATE $table SET process_tag = CASE WHEN is_processed = true THEN 'P' WHEN is_processed = false THEN '' ELSE null END");
            DB::statement("ALTER TABLE $table DROP COLUMN is_processed");
        }

        // ── from 2026_04_09_000001_convert_items_type_to_enum ──
        DB::statement('ALTER TABLE items ALTER COLUMN type TYPE varchar(1) USING type::text');
        DB::statement('DROP TYPE IF EXISTS item_type_kind');

        // ── from 2026_04_08_000018_convert_boolean_tag_columns ──
        $smallintColumns = [
            ['credit_memos',         'scan_tag'],
            ['debit_memos',          'scan_tag'],
            ['order_slips',          'scan_tag'],
            ['pickup_authorities',   'scan_tag'],
            ['sales_invoices',       'scan_tag'],
            ['scan_invoice_returns', 'scan_tag'],
            ['scan_van_invoices',    'scan_tag'],
            ['ar_ledgers',           'rs_tag'],
            ['warehouse_manifests',  'rs_tag'],
            ['warehouse_manifests',  'do_tag'],
        ];

        foreach ($smallintColumns as [$table, $column]) {
            DB::statement("ALTER TABLE $table ALTER COLUMN $column TYPE smallint USING (
                CASE
                    WHEN $column IS NULL THEN NULL
                    WHEN $column = true THEN 1
                    ELSE 0
                END
            )");
        }

        $varcharColumns = [
            ['scan_invoice_pending_items', 'scan_tag'],
            ['van_loadings',               'scan_tag'],
        ];

        foreach ($varcharColumns as [$table, $column]) {
            DB::statement("ALTER TABLE $table ALTER COLUMN $column TYPE varchar(2) USING (
                CASE
                    WHEN $column IS NULL THEN NULL
                    WHEN $column = true THEN '1'
                    ELSE '0'
                END
            )");
        }

        // ── from 2026_04_08_000017_convert_return_type_to_enum ──
        $tables = [
            'credit_memo_items',
            'damage_memo_items',
            'debit_memo_details',
            'debit_memo_items',
        ];

        foreach ($tables as $table) {
            DB::statement("ALTER TABLE $table ALTER COLUMN return_type TYPE varchar(20) USING return_type::text");
        }

        DB::statement('DROP TYPE IF EXISTS return_type_kind');

        // ── from 2026_04_08_000016_convert_transaction_type_to_enum ──
        $tables = [
            'sales_invoice_items',
            'warehouse_manifest_line_items',
            'sales_invoice_item_extensions',
            'scan_invoice_outstandings',
        ];

        foreach ($tables as $table) {
            DB::statement("ALTER TABLE $table ALTER COLUMN transaction_type TYPE varchar(1) USING transaction_type::text");
        }

        DB::statement('DROP TYPE IF EXISTS transaction_type_kind');

        Schema::table('sales_invoice_item_extensions', function (Blueprint $table) {
            $table->renameColumn('transaction_type', 'tr_type');
        });
        Schema::table('scan_invoice_outstandings', function (Blueprint $table) {
            $table->renameColumn('transaction_type', 'tr_type');
        });

        // ── from 2026_04_08_000013_convert_pay_type_to_enum ──
        $tables = [
            'customers' => 15, // restore original width
            'order_slips' => 10,
            'picklists' => 10,
            'sales_invoice_archives' => 10,
            'sales_invoices' => 10,
            'scan_invoice_pending_items' => 10,
            'scan_van_invoices' => 10,
            'van_loadings' => 10,
            'warehouse_manifest_documents' => 10,
        ];

        foreach ($tables as $table => $length) {
            DB::statement("ALTER TABLE $table ALTER COLUMN pay_type TYPE varchar($length) USING pay_type::text");
        }

        DB::statement('DROP TYPE IF EXISTS pay_type_kind');

        Schema::table('ar_ledger_items', function (Blueprint $table) {
            $table->renameColumn('payment_method', 'pay_type');
            $table->renameColumn('payment_method_amount', 'pay_type_amount');
        });

        // ── from 2026_04_08_000010_convert_volume_weight_uom_columns_to_enum ──
        $volumeUomTables = [
            'credit_memos', 'items', 'order_slips', 'picklist_lines',
            'picklists', 'sales_invoices', 'van_loadings',
        ];
        $uomVolumeTables = [
            'pickup_authorities', 'pickup_authority_items',
            'sales_invoice_archives', 'scan_invoice_pending_items',
            'scan_van_invoices',
        ];

        foreach ($volumeUomTables as $t) {
            DB::statement("ALTER TABLE $t ALTER COLUMN volume_uom TYPE varchar(3) USING volume_uom::text");
            DB::statement("ALTER TABLE $t ALTER COLUMN weight_uom TYPE varchar(3) USING weight_uom::text");
        }
        foreach ($uomVolumeTables as $t) {
            DB::statement("ALTER TABLE $t ALTER COLUMN uom_volume TYPE varchar(6) USING uom_volume::text");
            DB::statement("ALTER TABLE $t ALTER COLUMN uom_weight TYPE varchar(6) USING uom_weight::text");
        }

        DB::statement('DROP TYPE IF EXISTS volume_uom_kind');
        DB::statement('DROP TYPE IF EXISTS weight_uom_kind');

        // ── from 2026_04_08_000009_convert_uom_columns_to_enum ──
        $reverts = [
            ['credit_memo_items', 'uom', 6],
            ['damage_memo_details', 'uom', 6],
            ['damage_memo_items', 'uom', 6],
            ['debit_memo_details', 'uom', 6],
            ['debit_memo_items', 'uom', 6],
            ['item_histories', 'uom', 6],
            ['location_transfer_items', 'uom', 6],
            ['misc_stock_in_items', 'uom', 6],
            ['misc_stock_out_items', 'uom', 6],
            ['order_slip_items', 'uom', 6],
            ['physical_inventory_items', 'uom', 6],
            ['picklist_scan_items', 'uom', 6],
            ['pickup_authority_items', 'uom', 6],
            ['purchase_order_items', 'uom', 6],
            ['sales_invoice_item_extensions', 'uom', 6],
            ['sales_invoice_items', 'uom', 6],
            ['scan_invoice_outstandings', 'uom', 6],
            ['scan_invoice_pending_items', 'uom', 6],
            ['scan_invoice_return_items', 'uom', 6],
            ['scan_van_invoice_items', 'uom', 6],
            ['stock_adjustment_items', 'uom', 6],
            ['stock_receiving_batches', 'uom', 6],
            ['stock_receiving_items', 'uom', 6],
            ['transfer_in_items', 'uom', 6],
            ['transfer_out_items', 'uom', 6],
            ['van_loading_lines', 'uom', 6],
            ['warehouse_manifest_line_items', 'uom', 6],
            ['items', 'order_uom', 6],
            ['location_transfer_items', 'order_uom', 6],
            ['misc_stock_in_items', 'order_uom', 6],
            ['misc_stock_out_items', 'order_uom', 6],
            ['purchase_order_items', 'order_uom', 6],
            ['scan_van_invoice_items', 'order_uom', 6],
            ['stock_receiving_items', 'order_uom', 6],
            ['transfer_in_items', 'order_uom', 6],
            ['transfer_out_items', 'order_uom', 6],
            ['physical_inventory_items', 'warehouse_uom', 6],
            ['physical_inventory_items', 'count_uom', 6],
            ['scan_van_invoice_items', 'in_uom', 6],
            ['scan_van_invoice_items', 'out_uom', 6],
            ['van_loading_returns', 'in_uom', 6],
            ['van_loading_returns', 'out_uom', 6],
            ['van_loading_lines', 'ord_uom', 6],
            ['stock_receiving_items', 'po_uom', 6],
            ['items', 'price_10_uom', 6],
        ];

        foreach ($reverts as [$table, $col, $len]) {
            DB::statement("ALTER TABLE $table ALTER COLUMN $col TYPE varchar($len) USING $col::text");
        }

        DB::statement('DROP TYPE IF EXISTS uom_kind');

        // ── from 2026_04_08_000008_convert_location_transfer_locations_to_enum ──
        DB::statement('ALTER TABLE location_transfers ALTER COLUMN from_location TYPE varchar(20) USING from_location::text');
        DB::statement('ALTER TABLE location_transfers ALTER COLUMN to_location TYPE varchar(20) USING to_location::text');

        // ── from 2026_04_08_000007_convert_leftover_locations_to_enum ──
        $all = [
            'dispatch_clearings',
            'misc_stock_in_items',
            'misc_stock_out_items',
            'picklist_scan_items',
            'sales_invoice_archives',
            'scan_invoice_outstandings',
            'scan_invoice_pending_items',
            'scan_invoice_return_items',
            'scan_van_invoice_items',
            'stock_adjustment_items',
            'transfer_in_items',
            'transfer_out_items',
            'van_loading_lines',
            'van_loading_returns',
            'van_loadings',
            'warehouse_manifest_documents',
        ];

        foreach ($all as $table) {
            DB::statement("ALTER TABLE {$table} ALTER COLUMN location TYPE varchar(20) USING location::text");
        }

        $standard = array_diff($all, ['scan_invoice_return_items']);
        foreach ($standard as $table) {
            DB::statement("ALTER TABLE {$table} ADD CONSTRAINT {$table}_location_check CHECK (location IN ('STOCKROOM', 'SELLING AREA'))");
        }

        DB::statement("ALTER TABLE scan_invoice_return_items ADD CONSTRAINT scan_invoice_return_items_location_check CHECK (location IN ('STOCKROOM', 'SELLING AREA', 'BAD ORDER'))");

        // ── from 2026_04_08_000006_constrain_leftover_locations_to_enum ──
        $all = [
            'dispatch_clearings',
            'misc_stock_in_items',
            'misc_stock_out_items',
            'picklist_scan_items',
            'sales_invoice_archives',
            'scan_invoice_outstandings',
            'scan_invoice_pending_items',
            'scan_invoice_return_items',
            'scan_van_invoice_items',
            'stock_adjustment_items',
            'transfer_in_items',
            'transfer_out_items',
            'van_loading_lines',
            'van_loading_returns',
            'van_loadings',
            'warehouse_manifest_documents',
        ];

        foreach ($all as $table) {
            DB::statement("ALTER TABLE {$table} DROP CONSTRAINT IF EXISTS {$table}_location_check");
        }

        // ── from 2026_04_08_000005_convert_remaining_locations_to_enum ──
        $all = [
            'sales_invoices',
            'sales_invoice_items',
            'sales_invoice_item_extensions',
            'pickup_authorities',
            'pickup_authority_items',
            'scan_invoice_returns',
            'scan_van_invoices',
            'warehouse_manifest_line_items',
            'transfer_ins',
            'transfer_outs',
            'stock_receivings',
            'stock_receiving_items',
            'damage_memos',
            'damage_memo_items',
            'debit_memos',
            'debit_memo_items',
            'debit_memo_details',
            'misc_stock_ins',
            'misc_stock_outs',
            'physical_inventories',
            'purchase_orders',
            'stock_adjustments',
            'credit_memos',
            'credit_memo_items',
        ];

        foreach ($all as $table) {
            DB::statement("ALTER TABLE {$table} ALTER COLUMN location TYPE varchar(20) USING location::text");
        }

        // PostgreSQL does not support removing enum values, so we cannot
        // remove 'BAD ORDER' from location_kind here. Restore the original
        // per-table CHECK constraints instead.
        $withBadOrder = [
            'credit_memos',
            'credit_memo_items',
            'damage_memos',
            'damage_memo_items',
            'pickup_authorities',
            'pickup_authority_items',
            'scan_invoice_returns',
            'physical_inventories',
        ];
        $standard = array_diff($all, $withBadOrder);

        foreach ($standard as $table) {
            DB::statement("ALTER TABLE {$table} ADD CONSTRAINT {$table}_location_check CHECK (location IN ('STOCKROOM', 'SELLING AREA'))");
        }

        foreach ($withBadOrder as $table) {
            DB::statement("ALTER TABLE {$table} ADD CONSTRAINT {$table}_location_check CHECK (location IN ('STOCKROOM', 'SELLING AREA', 'BAD ORDER'))");
        }

        // ── from 2026_04_08_000004_extend_location_kind_enum ──
        // PostgreSQL does not support removing enum values. No-op.

        // ── from 2026_04_08_000003_constrain_remaining_locations_to_enum ──
        $all = [
            'sales_invoices',
            'sales_invoice_items',
            'sales_invoice_item_extensions',
            'scan_van_invoices',
            'warehouse_manifest_line_items',
            'transfer_ins',
            'transfer_outs',
            'stock_receivings',
            'stock_receiving_items',
            'debit_memos',
            'debit_memo_items',
            'debit_memo_details',
            'misc_stock_ins',
            'misc_stock_outs',
            'purchase_orders',
            'stock_adjustments',
            'credit_memos',
            'credit_memo_items',
            'damage_memos',
            'damage_memo_items',
            'pickup_authorities',
            'pickup_authority_items',
            'scan_invoice_returns',
            'physical_inventories',
        ];

        foreach ($all as $table) {
            DB::statement("ALTER TABLE {$table} DROP CONSTRAINT IF EXISTS {$table}_location_check");
        }

        // ── from 2026_04_08_000002_convert_order_slip_location_to_enum ──
        DB::statement('ALTER TABLE order_slips ALTER COLUMN location TYPE varchar(20) USING location::text');
        DB::statement('ALTER TABLE order_slip_items ALTER COLUMN location TYPE varchar(20) USING location::text');

        DB::statement('DROP TYPE IF EXISTS location_kind');

        DB::statement("ALTER TABLE order_slips ADD CONSTRAINT order_slips_location_check CHECK (location IN ('STOCKROOM', 'SELLING AREA'))");
        DB::statement("ALTER TABLE order_slip_items ADD CONSTRAINT order_slip_items_location_check CHECK (location IN ('STOCKROOM', 'SELLING AREA'))");

        // ── from 2026_04_08_000001_constrain_order_slip_location_to_enum ──
        DB::statement('ALTER TABLE order_slips DROP CONSTRAINT IF EXISTS order_slips_location_check');
        DB::statement('ALTER TABLE order_slip_items DROP CONSTRAINT IF EXISTS order_slip_items_location_check');
    }

    /**
     * @return list<string>
     */
    private function siTables(): array
    {
        return [
            'picklists',
            'picklist_lines',
            'customers',
            'scan_invoice_pending_items',
            'scan_van_invoices',
            'van_loadings',
        ];
    }
};
