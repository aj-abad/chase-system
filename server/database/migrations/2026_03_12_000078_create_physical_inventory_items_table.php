<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('physical_inventory_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('physical_inventory_id')->constrained()->cascadeOnDelete();
            $table->integer('line_number');
            $table->foreignId('item_id')->nullable()->constrained();
            $table->string('item_description', 35)->nullable();
            $table->decimal('qty', 13, 2)->nullable();
            $table->string('uom', 6)->nullable();
            $table->decimal('conversion', 7, 2)->nullable();
            $table->string('warehouse_uom', 6)->nullable();
            $table->decimal('warehouse_conversion', 7, 2)->nullable();
            $table->decimal('system_qty', 13, 2)->nullable();
            $table->decimal('counted_qty', 13, 2)->nullable();
            $table->string('count_uom', 6)->nullable();
            $table->decimal('count_conversion', 7, 2)->nullable();
            $table->decimal('variance', 13, 2)->nullable();
            $table->decimal('final_count', 13, 2)->nullable();
            $table->decimal('unit_cost', 13, 2)->nullable();
            $table->decimal('unit_price', 13, 2)->nullable();
            $table->string('supplier_code', 15)->nullable();
            $table->integer('department')->nullable();
            $table->integer('classification')->nullable();
            $table->integer('category')->nullable();
            $table->integer('sub_category')->nullable();
            $table->string('item_type', 1)->nullable();
            $table->boolean('taxable')->default(false);
            $table->string('tag', 1)->nullable();
            $table->boolean('process_tag')->default(false);
            $table->softDeletes();
            $table->timestamps();

            $table->index(['physical_inventory_id', 'line_number']);
            $table->index('item_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('physical_inventory_items');
    }
};
