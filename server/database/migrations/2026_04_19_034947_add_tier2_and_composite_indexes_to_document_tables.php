<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public $withinTransaction = false;

    /**
     * @var array<int, array{name: string, sql: string}>
     */
    private array $indexes = [
        // Single-column tier-2 indexes
        ['name' => 'customers_salesman_id_index',
         'sql' => 'CREATE INDEX CONCURRENTLY IF NOT EXISTS "customers_salesman_id_index" ON "customers" ("salesman_id")'],
        ['name' => 'customers_customer_group_id_index',
         'sql' => 'CREATE INDEX CONCURRENTLY IF NOT EXISTS "customers_customer_group_id_index" ON "customers" ("customer_group_id")'],
        ['name' => 'damage_memo_details_damage_memo_id_index',
         'sql' => 'CREATE INDEX CONCURRENTLY IF NOT EXISTS "damage_memo_details_damage_memo_id_index" ON "damage_memo_details" ("damage_memo_id")'],
        ['name' => 'damage_memo_details_item_id_index',
         'sql' => 'CREATE INDEX CONCURRENTLY IF NOT EXISTS "damage_memo_details_item_id_index" ON "damage_memo_details" ("item_id")'],
        ['name' => 'debit_memo_details_debit_memo_id_index',
         'sql' => 'CREATE INDEX CONCURRENTLY IF NOT EXISTS "debit_memo_details_debit_memo_id_index" ON "debit_memo_details" ("debit_memo_id")'],
        ['name' => 'debit_memo_details_item_id_index',
         'sql' => 'CREATE INDEX CONCURRENTLY IF NOT EXISTS "debit_memo_details_item_id_index" ON "debit_memo_details" ("item_id")'],
        ['name' => 'ar_payments_ar_ledger_id_index',
         'sql' => 'CREATE INDEX CONCURRENTLY IF NOT EXISTS "ar_payments_ar_ledger_id_index" ON "ar_payments" ("ar_ledger_id")'],
        ['name' => 'ar_payments_remittance_id_index',
         'sql' => 'CREATE INDEX CONCURRENTLY IF NOT EXISTS "ar_payments_remittance_id_index" ON "ar_payments" ("remittance_id")'],
        // picklist_lines has (picklist_id, order_slip_id) composite — standalone order_slip_id
        // serves order-slip => picklists traversal which filters by order_slip_id alone.
        ['name' => 'picklist_lines_order_slip_id_index',
         'sql' => 'CREATE INDEX CONCURRENTLY IF NOT EXISTS "picklist_lines_order_slip_id_index" ON "picklist_lines" ("order_slip_id")'],

        // Composite indexes for list-view filter+sort.
        // Both list endpoints: WHERE doc_status_id IN (...) ORDER BY id DESC LIMIT N.
        ['name' => 'credit_memos_doc_status_id_id_index',
         'sql' => 'CREATE INDEX CONCURRENTLY IF NOT EXISTS "credit_memos_doc_status_id_id_index" ON "credit_memos" ("doc_status_id", "id" DESC)'],
        ['name' => 'payment_remittances_doc_status_id_id_index',
         'sql' => 'CREATE INDEX CONCURRENTLY IF NOT EXISTS "payment_remittances_doc_status_id_id_index" ON "payment_remittances" ("doc_status_id", "id" DESC)'],
    ];

    public function up(): void
    {
        foreach ($this->indexes as $index) {
            DB::statement($index['sql']);
        }
    }

    public function down(): void
    {
        foreach (array_reverse($this->indexes) as $index) {
            DB::statement('DROP INDEX CONCURRENTLY IF EXISTS "' . $index['name'] . '"');
        }
    }
};
