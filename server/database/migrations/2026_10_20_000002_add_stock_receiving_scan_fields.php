<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('stock_receiving_items', fn (Blueprint $table) => $table->decimal('scan_qty', 13, 2)->default(0));
        Schema::table('stock_receivings', function (Blueprint $table) {
            $table->timestamp('scan_started_at')->nullable();
            $table->timestamp('scan_completed_at')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('stock_receiving_items', fn (Blueprint $table) => $table->dropColumn('scan_qty'));
        Schema::table('stock_receivings', fn (Blueprint $table) => $table->dropColumn(['scan_started_at', 'scan_completed_at']));
    }
};
