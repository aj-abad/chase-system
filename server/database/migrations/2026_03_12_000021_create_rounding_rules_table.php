<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('rounding_rules', function (Blueprint $table) {
            $table->id();
            $table->integer('legacy_code')->unique();
            $table->decimal('range_from', 3, 2)->nullable();
            $table->decimal('range_to', 3, 2)->nullable();
            $table->decimal('value', 7, 2)->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users');
            $table->foreignId('updated_by')->nullable()->constrained('users');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('rounding_rules');
    }
};
