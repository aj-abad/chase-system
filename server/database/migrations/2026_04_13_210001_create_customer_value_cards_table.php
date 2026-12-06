<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('customer_value_cards', function (Blueprint $table) {
            $table->id();
            $table->foreignId('customer_id')->unique()->constrained();
            $table->string('card_number', 20)->unique();
            $table->string('status', 10)->default('active');
            $table->date('enrolled_at');
            $table->date('expires_at')->nullable();
            $table->decimal('total_earned', 13, 2)->default(0);
            $table->decimal('total_claimed', 13, 2)->default(0);
            $table->string('remarks', 100)->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users');
            $table->foreignId('updated_by')->nullable()->constrained('users');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('customer_value_cards');
    }
};
