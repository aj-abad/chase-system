<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('misc_stock_in_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('misc_stock_in_id')->constrained()->cascadeOnDelete();
            $table->integer('line_number');
            $table->foreignId('item_id')->nullable()->constrained();
            $table->string('item_description', 35)->nullable();
            $table->decimal('qty', 13, 2)->nullable();
            $table->string('uom', 6)->nullable();
            $table->decimal('conversion', 7, 2)->nullable();
            $table->decimal('unit_price', 13, 2)->nullable();
            $table->decimal('item_price', 13, 2)->nullable();
            $table->decimal('unit_cost', 13, 2)->nullable();
            $table->decimal('item_cost', 13, 2)->nullable();
            $table->decimal('vat', 13, 2)->nullable();
            $table->string('order_uom', 6)->nullable();
            $table->decimal('order_conversion', 7, 2)->nullable();
            $table->decimal('net_cost', 13, 2)->nullable();
            $table->decimal('unit_net_cost', 13, 2)->nullable();
            $table->string('supplier_code', 15)->nullable();
            $table->decimal('supplier_cost', 13, 2)->nullable();
            $table->integer('department')->nullable();
            $table->integer('classification')->nullable();
            $table->integer('category')->nullable();
            $table->integer('sub_category')->nullable();
            $table->string('item_type', 1)->nullable();
            $table->boolean('taxable')->default(false);
            $table->boolean('with_serial')->default(false);
            $table->boolean('with_expiry')->default(false);
            $table->string('serial_no', 20)->nullable();
            $table->string('lot_no', 20)->nullable();
            $table->date('expiry')->nullable();
            $table->string('tag', 1)->nullable();
            $table->boolean('process_tag')->default(false);
            $table->decimal('to_qty', 13, 2)->nullable();
            $table->string('location', 20)->nullable();
            $table->timestamps();

            $table->index(['misc_stock_in_id', 'line_number']);
            $table->index('item_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('misc_stock_in_items');
    }
};
