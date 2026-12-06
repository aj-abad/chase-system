<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('ar_payment_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('ar_payment_id')->constrained()->cascadeOnDelete();
            $table->string('si_number', 20);
            $table->foreignId('sales_invoice_id')->nullable()->constrained()->nullOnDelete();
            $table->string('check_no', 20)->nullable();
            $table->string('customer_code', 15)->nullable();
            $table->string('company', 50)->nullable();
            $table->string('ar_type', 1)->nullable();
            $table->decimal('gross_amount', 13, 2)->nullable();
            $table->decimal('balance', 13, 2)->nullable();
            $table->decimal('cash_amount', 13, 2)->nullable();
            $table->decimal('check_amount', 13, 2)->nullable();
            $table->decimal('cm_amount', 13, 2)->nullable();
            $table->decimal('cn_amount', 13, 2)->nullable();
            $table->decimal('partial_amount', 13, 2)->nullable();
            $table->timestamps();

            $table->index(['ar_payment_id', 'si_number']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('ar_payment_items');
    }
};
