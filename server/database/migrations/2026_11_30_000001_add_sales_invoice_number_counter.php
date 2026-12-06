<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('sales_invoice_archives', function (Blueprint $table) {
            $table->index('si_number');
        });

        DB::table('number_counters')->insert([
            'key' => 'sales:invoice_no',
            'current_value' => max(
                0,
                (int) DB::table('sales_invoices')->max('si_number'),
                (int) DB::table('sales_invoice_archives')->max('si_number'),
            ),
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }

    public function down(): void
    {
        DB::table('number_counters')->where('key', 'sales:invoice_no')->delete();

        Schema::table('sales_invoice_archives', function (Blueprint $table) {
            $table->dropIndex(['si_number']);
        });
    }
};
