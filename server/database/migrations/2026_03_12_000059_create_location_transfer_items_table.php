<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('location_transfer_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('location_transfer_id')->constrained()->cascadeOnDelete();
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
            $table->smallInteger('price_level')->nullable();
            $table->decimal('secondary_qty', 13, 2)->nullable();
            $table->decimal('price_1', 13, 2)->nullable();
            $table->decimal('price_2', 13, 2)->nullable();
            $table->decimal('price_3', 13, 2)->nullable();
            $table->decimal('price_4', 13, 2)->nullable();
            $table->decimal('price_5', 13, 2)->nullable();
            $table->decimal('price_6', 13, 2)->nullable();
            $table->decimal('price_7', 13, 2)->nullable();
            $table->decimal('price_8', 13, 2)->nullable();
            $table->decimal('price_9', 13, 2)->nullable();
            $table->decimal('price_10', 13, 2)->nullable();
            $table->timestamps();

            $table->index(['location_transfer_id', 'line_number']);
            $table->index('item_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('location_transfer_items');
    }
};
