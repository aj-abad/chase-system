<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Preserve legacy primary keys in the new schema (ETL "Category A" + "Category B").
 *
 * This runs LAST, after every historical create/alter migration, so those
 * migrations still see the original `legacy_doc_no` / `legacy_code` columns
 * when they reference them. The end state after `migrate:fresh` is:
 *
 *   A. Transaction headers + numeric masters — the legacy doc_no / numeric code
 *      IS the primary key. The redundant column is dropped; ETL inserts the
 *      value straight into `id` (a serial that accepts explicit inserts) and
 *      resyncs the sequence to MAX(id)+1.
 *
 *   B. Alphanumeric master codes — kept as a first-class, permanent business
 *      key. `legacy_code` is renamed to `code` (no longer "legacy"; still used
 *      going forward). The surrogate bigint `id` stays the PK and every *_id
 *      foreign key is untouched.
 *
 * "Category C" tables (non-unique / composite / merge legacy keys — scan
 * outstandings, cashier deposits, sales_invoice_archives, cheques, the string
 * credit_notes, the product hierarchy, cn_customers) are intentionally left
 * as-is: their legacy key cannot be a 1:1 primary key.
 */
return new class extends Migration
{
    /** A: transaction headers whose unique integer legacy_doc_no becomes `id`. */
    private array $dropDocNo = [
        'sales_invoices',
        'order_slips',
        'credit_memos',
        'dispatch_clearings',
        'warehouse_manifests',
        'warehouse_manifest_documents',
        'stock_receivings',
        'ar_ledgers',
        'ar_payments',
        'scan_invoice_returns',
        'scan_van_invoices',
        'pickup_authorities',
        'payment_remittances',
        'location_transfers',
        'transfer_ins',
        'transfer_outs',
        'misc_stock_ins',
        'misc_stock_outs',
        'stock_adjustments',
        'damage_memos',
        'debit_memos',
        'purchase_orders',
        'physical_inventories',
        'return_credit_notes',
        'picklists',
        'van_loadings',
        'value_points',
        'servicing_orders',
    ];

    /** A: numeric masters whose unique integer legacy_code becomes `id`. */
    private array $dropCode = [
        'departments',
        'depository_accounts',
        'companies',
        'rounding_rules',
    ];

    /** B: alphanumeric masters — rename legacy_code -> code, keep surrogate id. */
    private array $renameCode = [
        'users',
        'customer_types',
        'customer_groups',
        'areas',
        'routes',
        'salesman_groups',
        'banks',
        'ar_codes',
        'units_of_measure',
        'bad_order_types',
        'branches',
        'discounts',
        'add_ons',
        'vehicles',
        'suppliers',
        'items',
        'salesmen',
        'customers',
        'team_leaders',
    ];

    public function up(): void
    {
        foreach (array_merge($this->dropDocNo, $this->dropCode) as $table) {
            $column = in_array($table, $this->dropCode, true) ? 'legacy_code' : 'legacy_doc_no';
            if (Schema::hasColumn($table, $column)) {
                Schema::table($table, function (Blueprint $t) use ($column) {
                    $t->dropColumn($column);
                });
            }
        }

        foreach ($this->renameCode as $table) {
            if (Schema::hasColumn($table, 'legacy_code') && ! Schema::hasColumn($table, 'code')) {
                Schema::table($table, function (Blueprint $t) {
                    $t->renameColumn('legacy_code', 'code');
                });
            }
        }
    }

    public function down(): void
    {
        foreach ($this->renameCode as $table) {
            if (Schema::hasColumn($table, 'code') && ! Schema::hasColumn($table, 'legacy_code')) {
                Schema::table($table, function (Blueprint $t) {
                    $t->renameColumn('code', 'legacy_code');
                });
            }
        }

        // Best-effort: re-add the dropped columns (nullable, no unique/values —
        // data is rebuilt from ETL, so exact restoration isn't required).
        foreach ($this->dropDocNo as $table) {
            if (! Schema::hasColumn($table, 'legacy_doc_no')) {
                Schema::table($table, function (Blueprint $t) {
                    $t->bigInteger('legacy_doc_no')->nullable();
                });
            }
        }
        foreach ($this->dropCode as $table) {
            if (! Schema::hasColumn($table, 'legacy_code')) {
                Schema::table($table, function (Blueprint $t) {
                    $t->integer('legacy_code')->nullable();
                });
            }
        }
    }
};
