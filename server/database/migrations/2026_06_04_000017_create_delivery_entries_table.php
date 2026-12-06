<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /** Goods-receipt entry — sourced from cn-db `acc.delivery_entry`. */
    public function up(): void
    {
        Schema::create('delivery_entries', function (Blueprint $table) {
            $table->id();
            $table->integer('legacy_entry_id')->nullable()->unique();
            $table->foreignId('vendor_id')->nullable()->constrained()->nullOnDelete();
            $table->integer('legacy_vendor_id')->nullable();
            $table->string('user_id', 30)->nullable();
            $table->string('receiving_no')->nullable();
            $table->string('delivery_status', 20)->nullable();
            $table->string('term_code', 30)->nullable();
            $table->string('is_prepaid', 1)->nullable();
            $table->date('delivery_date')->nullable();
            $table->date('trans_date')->nullable();
            $table->date('due_date')->nullable();
            $table->timestamps();
            $table->index('vendor_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('delivery_entries');
    }
};
