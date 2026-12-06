<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Phase 2.1b — Convert 58 varchar user-reference columns to FK integers.
 *
 * Pattern per column: add nullable bigint *_id → backfill via
 * users.legacy_code → add FK constraint + index → drop old varchar column.
 *
 * Depends on 000006 (which ensures every referenced legacy code has a
 * matching users row).
 */
return new class extends Migration
{
    /**
     * Map of [table => [[old_column, new_column], ...]]
     *
     * Grouped by table so we can batch DDL + backfill per table.
     */
    private function columnMap(): array
    {
        return [
            'ar_ledgers' => [
                ['posted_by', 'posted_by_id'],
                ['cancelled_by', 'cancelled_by_id'],
            ],
            'ar_payments' => [
                ['posted_by', 'posted_by_id'],
            ],
            'cashier_deposits' => [
                ['posted_by', 'posted_by_id'],
                ['printed_by', 'printed_by_id'],
            ],
            'cashier_switchings' => [
                ['posted_by', 'posted_by_id'],
                ['printed_by', 'printed_by_id'],
            ],
            'damage_memos' => [
                ['posted_by', 'posted_by_id'],
                ['printed_by', 'printed_by_id'],
            ],
            'damage_memo_details' => [
                ['scanned_by', 'scanned_by_id'],
            ],
            'debit_memos' => [
                ['posted_by', 'posted_by_id'],
                ['printed_by', 'printed_by_id'],
            ],
            'dispatch_clearings' => [
                ['posted_by', 'posted_by_id'],
            ],
            'location_transfers' => [
                ['posted_by', 'posted_by_id'],
                ['printed_by', 'printed_by_id'],
            ],
            'misc_stock_ins' => [
                ['posted_by', 'posted_by_id'],
                ['printed_by', 'printed_by_id'],
                ['sent_by', 'sent_by_id'],
            ],
            'misc_stock_outs' => [
                ['posted_by', 'posted_by_id'],
                ['printed_by', 'printed_by_id'],
                ['sent_by', 'sent_by_id'],
            ],
            'payment_remittances' => [
                ['posted_by', 'posted_by_id'],
                ['printed_by', 'printed_by_id'],
            ],
            'physical_inventories' => [
                ['posted_by', 'posted_by_id'],
                ['printed_by', 'printed_by_id'],
            ],
            'picklists' => [
                ['posted_by', 'posted_by_id'],
                ['printed_by', 'printed_by_id'],
            ],
            'pickup_authorities' => [
                ['posted_by', 'posted_by_id'],
                ['printed_by', 'printed_by_id'],
            ],
            'purchase_orders' => [
                ['posted_by', 'posted_by_id'],
                ['printed_by', 'printed_by_id'],
            ],
            'sales_invoice_archives' => [
                ['posted_by', 'posted_by_id'],
                ['printed_by', 'printed_by_id'],
                ['ar_user', 'ar_user_id'],
            ],
            'scan_invoice_returns' => [
                ['posted_by', 'posted_by_id'],
                ['printed_by', 'printed_by_id'],
            ],
            'scan_van_invoices' => [
                ['posted_by', 'posted_by_id'],
                ['printed_by', 'printed_by_id'],
            ],
            'stock_adjustments' => [
                ['posted_by', 'posted_by_id'],
                ['printed_by', 'printed_by_id'],
            ],
            'transfer_ins' => [
                ['posted_by', 'posted_by_id'],
                ['printed_by', 'printed_by_id'],
                ['sent_by', 'sent_by_id'],
            ],
            'transfer_outs' => [
                ['posted_by', 'posted_by_id'],
                ['printed_by', 'printed_by_id'],
                ['sent_by', 'sent_by_id'],
            ],
            'van_loadings' => [
                ['posted_by', 'posted_by_id'],
                ['printed_by', 'printed_by_id'],
            ],
            'ar_ledger_items' => [
                ['ar_user', 'ar_user_id'],
            ],
            'item_histories' => [
                ['created_user', 'created_by_id'],
                ['posted_user', 'posted_by_id'],
            ],
            'customer_histories' => [
                ['posted_user', 'posted_by_id'],
            ],
            'supplier_histories' => [
                ['posted_user', 'posted_by_id'],
            ],
            'cost_histories' => [
                ['updated_user', 'updated_by_id'],
            ],
            'items' => [
                ['last_delivered_by', 'last_delivered_by_id'],
                ['last_sold_by', 'last_sold_by_id'],
                ['last_inventory_by', 'last_inventory_by_id'],
                ['last_adjusted_by', 'last_adjusted_by_id'],
            ],
        ];
    }

    public function up(): void
    {
        $map = $this->columnMap();

        foreach ($map as $table => $columns) {
            // 1. Add new nullable bigint columns
            Schema::table($table, function (Blueprint $blueprint) use ($columns) {
                foreach ($columns as [$oldCol, $newCol]) {
                    $blueprint->unsignedBigInteger($newCol)->nullable();
                }
            });

            // 2. Backfill — single UPDATE per table joining on users.legacy_code
            foreach ($columns as [$oldCol, $newCol]) {
                DB::statement("
                    UPDATE {$table}
                    SET {$newCol} = u.id
                    FROM users u
                    WHERE TRIM({$table}.\"{$oldCol}\") = u.legacy_code
                      AND {$table}.\"{$oldCol}\" IS NOT NULL
                      AND TRIM({$table}.\"{$oldCol}\") != ''
                ");
            }

            // 3. Add FK constraints + indexes, drop old varchar columns
            Schema::table($table, function (Blueprint $blueprint) use ($columns) {
                foreach ($columns as [$oldCol, $newCol]) {
                    $blueprint->foreign($newCol)->references('id')->on('users');
                    $blueprint->index($newCol);
                    $blueprint->dropColumn($oldCol);
                }
            });
        }
    }

    public function down(): void
    {
        $map = $this->columnMap();

        foreach ($map as $table => $columns) {
            Schema::table($table, function (Blueprint $blueprint) use ($columns) {
                foreach ($columns as [$oldCol, $newCol]) {
                    $blueprint->dropForeign([$newCol]);
                    $blueprint->dropIndex([$newCol]);
                }
            });

            // Re-create varchar columns and backfill from users.legacy_code
            Schema::table($table, function (Blueprint $blueprint) use ($columns) {
                foreach ($columns as [$oldCol, $newCol]) {
                    $maxLen = $oldCol === 'updated_user' ? 20 : 15;
                    $blueprint->string($oldCol, $maxLen)->nullable();
                }
            });

            foreach ($columns as [$oldCol, $newCol]) {
                DB::statement("
                    UPDATE {$table}
                    SET \"{$oldCol}\" = u.legacy_code
                    FROM users u
                    WHERE {$table}.{$newCol} = u.id
                      AND {$table}.{$newCol} IS NOT NULL
                ");
            }

            Schema::table($table, function (Blueprint $blueprint) use ($columns) {
                foreach ($columns as [$oldCol, $newCol]) {
                    $blueprint->dropColumn($newCol);
                }
            });
        }
    }
};
