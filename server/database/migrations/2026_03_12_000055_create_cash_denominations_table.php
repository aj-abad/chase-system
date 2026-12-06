<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('cash_denominations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('payment_remittance_id')->constrained()->cascadeOnDelete();
            $table->decimal('amount_1000', 13, 2)->nullable();
            $table->integer('quantity_1000')->nullable();
            $table->decimal('amount_500', 13, 2)->nullable();
            $table->integer('quantity_500')->nullable();
            $table->decimal('amount_200', 13, 2)->nullable();
            $table->integer('quantity_200')->nullable();
            $table->decimal('amount_100', 13, 2)->nullable();
            $table->decimal('quantity_100', 13, 2)->nullable();
            $table->decimal('amount_50', 13, 2)->nullable();
            $table->integer('quantity_50')->nullable();
            $table->decimal('amount_20', 13, 2)->nullable();
            $table->integer('quantity_20')->nullable();
            $table->decimal('coins', 13, 2)->nullable();
            $table->timestamps();

        });
    }

    public function down(): void
    {
        Schema::dropIfExists('cash_denominations');
    }
};
