<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('dispatch_clearing_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('dispatch_clearing_id')->constrained()->cascadeOnDelete();
            $table->integer('si_number');
            $table->string('customer_code', 15)->nullable();
            $table->string('company', 50)->nullable();
            $table->string('ar_type', 1)->nullable();
            $table->decimal('gross_amount', 13, 2)->nullable();
            $table->decimal('cash_amount', 13, 2)->nullable();
            $table->decimal('cm_amount', 13, 2)->nullable();
            $table->decimal('check_amount', 13, 2)->nullable();
            $table->decimal('cn_amount', 13, 2)->nullable();
            $table->decimal('unassigned_amount', 13, 2)->nullable();
            $table->timestamps();

            $table->index(['dispatch_clearing_id', 'si_number']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('dispatch_clearing_items');
    }
};
