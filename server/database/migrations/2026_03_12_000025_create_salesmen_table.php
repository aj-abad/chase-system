<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('salesmen', function (Blueprint $table) {
            $table->id();
            $table->string('legacy_code', 15)->unique();
            $table->string('name', 30)->nullable();
            $table->string('type', 4)->nullable();
            $table->tinyInteger('price_level')->nullable();
            $table->string('nature', 20)->nullable();
            $table->foreignId('salesman_group_id')->nullable()->constrained();
            $table->decimal('commission', 8, 2)->nullable();
            $table->decimal('quota', 8, 2)->nullable();
            $table->boolean('is_active')->default(true);
            $table->foreignId('created_by')->nullable()->constrained('users');
            $table->timestamps();

            $table->index('name');
            $table->index('type');
            $table->index('nature');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('salesmen');
    }
};
