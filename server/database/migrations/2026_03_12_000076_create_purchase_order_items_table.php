<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('purchase_order_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('purchase_order_id')->constrained()->cascadeOnDelete();
            $table->integer('line_number');
            $table->foreignId('item_id')->nullable()->constrained();
            $table->string('item_description', 35)->nullable();
            $table->decimal('qty', 13, 2)->nullable();
            $table->string('uom', 6)->nullable();
            $table->decimal('conversion', 7, 2)->nullable();
            $table->decimal('po_unit_cost', 13, 2)->nullable();
            $table->decimal('po_item_cost', 13, 2)->nullable();
            $table->decimal('add_amount', 13, 2)->nullable();
            $table->decimal('vat', 13, 2)->nullable();
            $table->string('order_uom', 6)->nullable();
            $table->decimal('order_conversion', 7, 2)->nullable();
            $table->decimal('net_cost', 13, 2)->nullable();
            $table->decimal('unit_net_cost', 13, 2)->nullable();
            $table->decimal('rr_qty', 13, 2)->nullable();
            $table->decimal('special_order', 13, 2)->nullable();
            $table->decimal('stocks', 13, 2)->nullable();
            $table->decimal('stocks_stockroom', 13, 2)->nullable();
            $table->decimal('stocks_selling_area', 13, 2)->nullable();
            $table->decimal('stocks_bin', 13, 2)->nullable();
            $table->string('supplier_code', 15)->nullable();
            $table->decimal('supplier_cost', 13, 2)->nullable();
            $table->decimal('unit_supplier_cost', 13, 2)->nullable();
            $table->integer('department')->nullable();
            $table->integer('classification')->nullable();
            $table->integer('category')->nullable();
            $table->integer('sub_category')->nullable();
            $table->string('item_type', 1)->nullable();
            $table->boolean('taxable')->default(false);
            $table->boolean('with_serial')->default(false);
            $table->boolean('with_expiry')->default(false);
            $table->string('tag', 1)->nullable();
            $table->boolean('process_tag')->default(false);
            $table->timestamps();

            $table->index(['purchase_order_id', 'line_number']);
            $table->index('item_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('purchase_order_items');
    }
};
