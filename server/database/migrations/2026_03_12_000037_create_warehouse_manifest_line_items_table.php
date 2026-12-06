<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('warehouse_manifest_line_items', function (Blueprint $table) {
            $table->id();
            $table->integer('wrr_no')->nullable();
            $table->integer('doc_no')->nullable();
            $table->integer('line_number');
            $table->foreignId('item_id')->nullable()->constrained();
            $table->string('item_description', 35)->nullable();
            $table->tinyInteger('price_level')->nullable();
            $table->decimal('qty', 13, 2)->nullable();
            $table->string('uom', 6)->nullable();
            $table->decimal('conversion', 7, 2)->nullable();
            $table->decimal('price', 13, 2)->nullable();
            $table->decimal('amount', 13, 2)->nullable();
            $table->decimal('gross', 13, 2)->nullable();
            $table->decimal('vat', 13, 2)->nullable();
            $table->tinyInteger('discount_code')->nullable();
            $table->decimal('discount_1', 13, 2)->nullable();
            $table->decimal('discount_2', 13, 2)->nullable();
            $table->decimal('discount_3', 13, 2)->nullable();
            $table->decimal('discount_4', 13, 2)->nullable();
            $table->decimal('discount_5', 13, 2)->nullable();
            $table->decimal('discount_a', 13, 2)->nullable();
            $table->decimal('discount_amount', 13, 2)->nullable();
            $table->string('discount_tag', 10)->nullable();
            $table->string('discount_string', 20)->nullable();
            $table->decimal('net_cost', 13, 2)->nullable();
            $table->decimal('unit_net_cost', 13, 2)->nullable();
            $table->decimal('os_qty', 13, 2)->nullable();
            $table->decimal('os_conversion', 7, 2)->nullable();
            $table->decimal('return_qty', 13, 2)->nullable();
            $table->decimal('return_conversion', 7, 2)->nullable();
            $table->decimal('scan_qty', 13, 2)->nullable();
            $table->decimal('scan_conversion', 7, 2)->nullable();
            $table->string('supplier_code', 6)->nullable();
            $table->decimal('supplier_cost', 13, 2)->nullable();
            $table->string('item_type', 1)->nullable();
            $table->boolean('taxable')->nullable();
            $table->boolean('with_serial')->nullable();
            $table->boolean('with_expiry')->nullable();
            $table->string('serial_no', 20)->nullable();
            $table->string('lot_no', 20)->nullable();
            $table->date('expiry')->nullable();
            $table->string('location', 20)->nullable();
            $table->string('salesman_code', 15)->nullable();
            $table->string('salesman_desc', 30)->nullable();
            $table->string('transaction_type', 1)->nullable();
            $table->string('tag', 1)->nullable();
            $table->tinyInteger('p_tag')->nullable();
            $table->timestamps();

            $table->index('wrr_no');
            $table->index('doc_no');
            $table->index('item_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('warehouse_manifest_line_items');
    }
};
