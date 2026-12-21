<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('ar_ledgers', function (Blueprint $table) {
            $table->boolean('invoice_effects_applied')->default(true);
        });
    }

    public function down(): void
    {
        Schema::table('ar_ledgers', function (Blueprint $table) {
            $table->dropColumn('invoice_effects_applied');
        });
    }
};
