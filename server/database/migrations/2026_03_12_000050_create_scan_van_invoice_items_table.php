<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('scan_van_invoice_items', function (Blueprint $table) {
            $table->id();
            $table->string('source_table', 10)->nullable();
            $table->foreignId('scan_van_invoice_id')->constrained()->cascadeOnDelete();
            $table->string('doc_type', 4)->nullable();
            $table->string('salesman_code', 15)->nullable();
            $table->string('list_tag', 1)->nullable();
            $table->string('tag', 1)->nullable();
            $table->integer('line_number');
            $table->foreignId('item_id')->nullable()->constrained();
            $table->string('item_description', 35)->nullable();
            $table->decimal('qty', 13, 2)->nullable();
            $table->decimal('scanned_qty', 13, 2)->nullable();
            $table->string('uom', 6)->nullable();
            $table->decimal('conversion', 7, 2)->nullable();
            $table->decimal('price', 13, 2)->nullable();
            $table->decimal('amount', 13, 2)->nullable();
            $table->decimal('gross', 13, 2)->nullable();
            $table->decimal('vat', 13, 2)->nullable();
            $table->decimal('vs_unit_price', 13, 2)->nullable();
            $table->decimal('vs_item_price', 13, 2)->nullable();
            $table->decimal('vs_unit_cost', 13, 2)->nullable();
            $table->decimal('vs_item_cost', 13, 2)->nullable();
            $table->decimal('out_qty', 13, 2)->nullable();
            $table->string('out_uom', 6)->nullable();
            $table->decimal('out_conversion', 7, 2)->nullable();
            $table->decimal('out_price', 13, 2)->nullable();
            $table->decimal('out_amount', 13, 2)->nullable();
            $table->decimal('in_qty', 13, 2)->nullable();
            $table->string('in_uom', 6)->nullable();
            $table->decimal('in_conversion', 7, 2)->nullable();
            $table->decimal('in_price', 13, 2)->nullable();
            $table->decimal('in_amount', 13, 2)->nullable();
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
            $table->string('location', 20)->nullable();
            $table->string('stat', 1)->nullable();
            $table->tinyInteger('disc_code')->nullable();
            $table->decimal('disc_1', 7, 2)->nullable();
            $table->decimal('disc_2', 7, 2)->nullable();
            $table->decimal('disc_3', 7, 2)->nullable();
            $table->decimal('disc_4', 7, 2)->nullable();
            $table->decimal('disc_5', 7, 2)->nullable();
            $table->decimal('disc_amount', 13, 2)->nullable();
            $table->string('disc_tag', 10)->nullable();
            $table->string('disc_str', 20)->nullable();
            $table->timestamps();

            $table->index(['scan_van_invoice_id', 'line_number']);
            $table->index('item_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('scan_van_invoice_items');
    }
};
