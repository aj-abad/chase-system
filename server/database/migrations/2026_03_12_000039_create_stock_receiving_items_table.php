<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('stock_receiving_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('stock_receiving_id')->constrained('stock_receivings')->cascadeOnDelete();
            $table->integer('line_number');
            $table->foreignId('item_id')->nullable()->constrained();
            $table->string('item_description', 35)->nullable();
            $table->decimal('qty', 13, 2)->nullable();
            $table->string('uom', 6)->nullable();
            $table->decimal('conversion', 7, 2)->nullable();
            $table->decimal('rr_unit_cost', 13, 2)->nullable();
            $table->decimal('rr_gross_cost', 13, 2)->nullable();
            $table->decimal('discount_1', 7, 2)->nullable();
            $table->decimal('discount_2', 7, 2)->nullable();
            $table->decimal('discount_3', 7, 2)->nullable();
            $table->decimal('discount_4', 7, 2)->nullable();
            $table->decimal('discount_5', 7, 2)->nullable();
            $table->string('discount_additional', 20)->nullable();
            $table->decimal('rr_item_cost', 13, 2)->nullable();
            $table->decimal('add_amount', 13, 2)->nullable();
            $table->decimal('vat', 13, 2)->nullable();
            $table->string('order_uom', 6)->nullable();
            $table->decimal('order_conversion', 7, 2)->nullable();
            $table->decimal('net_cost', 13, 2)->nullable();
            $table->decimal('unit_net_cost', 13, 2)->nullable();
            $table->decimal('po_cost', 13, 2)->nullable();
            $table->decimal('po_qty', 13, 2)->nullable();
            $table->string('po_uom', 6)->nullable();
            $table->decimal('po_conversion', 7, 2)->nullable();
            $table->decimal('po_amount', 13, 2)->nullable();
            $table->string('supplier_code', 15)->nullable();
            $table->decimal('supplier_cost', 13, 2)->nullable();
            $table->string('item_type', 1)->nullable();
            $table->boolean('taxable')->nullable();
            $table->boolean('with_serial')->nullable();
            $table->boolean('with_expiry')->nullable();
            $table->string('serial_no', 20)->nullable();
            $table->string('lot_no', 20)->nullable();
            $table->date('expiry')->nullable();
            $table->string('location', 20)->nullable();
            $table->string('tag', 1)->nullable();
            $table->tinyInteger('process_tag')->nullable();
            $table->timestamps();

            $table->index(['stock_receiving_id', 'line_number']);
            $table->index('item_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('stock_receiving_items');
    }
};
