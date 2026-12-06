<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Several columns were defined as varchar(15) but the legacy SQL Server
 * source columns are char(20). Data that uses the full width causes
 * "value too long for type character varying(15)" on insert.
 */
return new class extends Migration
{
    public function up(): void
    {
        // salesman_code: legacy SMANCODE is char(20) in TSI1/TOS1/TCM1/TSIX/WRR etc.
        $salesmanCodeTables = [
            'sales_invoices',
            'sales_invoice_items',
            'order_slips',
            'order_slip_items',
            'credit_memos',
            'credit_memo_items',
            'warehouse_manifest_documents',
            'warehouse_manifest_line_items',
            'payment_remittances',
        ];

        foreach ($salesmanCodeTables as $table) {
            if (Schema::hasColumn($table, 'salesman_code')) {
                Schema::table($table, function (Blueprint $table) {
                    $table->string('salesman_code', 20)->nullable()->change();
                });
            }
        }

        // salesman_code in scan subsidiary tables
        $scanSalesmanTables = [
            'scan_invoice_outstandings',
            'scan_van_invoice_items',
        ];

        foreach ($scanSalesmanTables as $table) {
            if (Schema::hasColumn($table, 'salesman_code')) {
                Schema::table($table, function (Blueprint $table) {
                    $table->string('salesman_code', 20)->nullable()->change();
                });
            }
        }

        // ref_no: legacy REFNO is varchar(20) in TTI1/TTO1/TMSCI1/TMSCO1
        $refNoTables = [
            'location_transfers',
            'transfer_ins',
            'transfer_outs',
            'misc_stock_ins',
            'misc_stock_outs',
            'stock_adjustments',
        ];

        foreach ($refNoTables as $table) {
            if (Schema::hasColumn($table, 'ref_no')) {
                Schema::table($table, function (Blueprint $table) {
                    $table->string('ref_no', 20)->nullable()->change();
                });
            }
        }

        // NOTE: cost_histories.updated_user (char(20)) is now defined at its
        // final width directly in create_cost_histories_table (folded).
    }

    public function down(): void
    {
        // Not shrinking back — data may already exceed 15 chars
    }
};
