<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('value_point_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('value_point_id')->constrained()->cascadeOnDelete();
            $table->smallInteger('line_number');
            $table->decimal('points', 13, 2);
            $table->decimal('base_amount', 13, 2)->nullable();
            $table->decimal('point_rate', 7, 4)->nullable();
            $table->string('remarks', 100)->nullable();
            $table->timestamps();

            $table->index(['value_point_id', 'line_number']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('value_point_items');
    }
};
