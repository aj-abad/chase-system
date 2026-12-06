<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * The "branch" a stock transfer goes to (or comes from) is a supplier. Legacy's
 * BRANCH table was loaded with the supplier list — 63 rows of V-codes and
 * older numeric codes for the same suppliers, plus "00 WAREHOUSE" — and 85%
 * of transfer-outs, 85% of transfer-ins and 54 of 57 misc stock-ins name a
 * supplier by its code (SME, 7-7: "dapat supplier po ang lalabas dito";
 * TTO1 #3368 = V37 BEVI ASIA PACIFIC, INC.). branch_id stays for the rest:
 * the company warehouse and the few branch-only codes.
 */
return new class extends Migration
{
    private const TABLES = ['transfer_outs', 'transfer_ins', 'misc_stock_ins'];

    public function up(): void
    {
        foreach (self::TABLES as $table) {
            Schema::table($table, function (Blueprint $t) {
                $t->foreignId('supplier_id')->nullable()->after('branch_id')->constrained('suppliers');
            });
        }
    }

    public function down(): void
    {
        foreach (self::TABLES as $table) {
            Schema::table($table, function (Blueprint $t) {
                $t->dropConstrainedForeignId('supplier_id');
            });
        }
    }
};
