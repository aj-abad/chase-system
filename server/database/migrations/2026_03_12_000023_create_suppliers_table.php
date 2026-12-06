<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('suppliers', function (Blueprint $table) {
            $table->id();
            $table->string('legacy_code', 15)->unique();
            $table->string('name', 100)->nullable();
            $table->string('address_street', 100)->nullable();
            $table->string('address_other', 100)->nullable();
            $table->string('zip_code', 10)->nullable();
            $table->string('email', 100)->nullable();
            $table->string('contact_person', 60)->nullable();
            $table->string('contact_position', 30)->nullable();
            $table->string('remarks', 60)->nullable();
            $table->string('phone_1', 30)->nullable();
            $table->string('phone_2', 30)->nullable();
            $table->string('phone_3', 30)->nullable();
            $table->decimal('terms', 8, 2)->nullable();
            $table->decimal('discount_4', 8, 2)->nullable();
            $table->decimal('discount_5', 8, 2)->nullable();
            $table->decimal('discount_6', 8, 2)->nullable();
            $table->decimal('discount_7', 8, 2)->nullable();
            $table->decimal('min_order', 8, 2)->nullable();
            $table->decimal('multiplier', 8, 2)->nullable();
            $table->decimal('visit_frequency', 8, 2)->nullable();
            $table->decimal('delivery_days', 8, 2)->nullable();
            $table->string('status', 10)->nullable();
            $table->decimal('credit_limit', 13, 2)->nullable();
            $table->decimal('credit_balance', 13, 2)->nullable();
            $table->decimal('debit_memo', 13, 2)->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users');
            $table->timestamps();

            $table->index('name');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('suppliers');
    }
};
