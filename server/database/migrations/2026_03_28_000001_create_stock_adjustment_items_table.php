<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('stock_adjustment_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('stock_adjustment_id')->constrained()->cascadeOnDelete();
            $table->integer('line_number')->nullable();
            $table->foreignId('item_id')->nullable()->constrained('items');
            $table->string('item_description', 35)->nullable();
            $table->decimal('qty', 13, 2)->nullable();
            $table->string('uom', 6)->nullable();
            $table->decimal('conversion', 7, 2)->nullable();
            $table->string('adjustment_type', 20)->nullable();
            $table->string('location', 20)->nullable();
            $table->string('remarks', 100)->nullable();
            $table->timestamps();

            $table->index(['stock_adjustment_id', 'line_number']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('stock_adjustment_items');
    }
};
