<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('debit_memo_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('debit_memo_id')->constrained()->cascadeOnDelete();
            $table->integer('line_number');
            $table->date('dm_date')->nullable();
            $table->integer('rr_no')->nullable();
            $table->date('rr_date')->nullable();
            $table->foreignId('item_id')->nullable()->constrained();
            $table->string('item_description', 35)->nullable();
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
            $table->decimal('discount_additional', 13, 2)->nullable();
            $table->decimal('discount_amount', 13, 2)->nullable();
            $table->tinyInteger('service_code')->nullable();
            $table->decimal('service_percent', 13, 2)->nullable();
            $table->decimal('service_additional', 13, 2)->nullable();
            $table->decimal('service_amount', 13, 2)->nullable();
            $table->decimal('net_cost', 13, 2)->nullable();
            $table->decimal('unit_net_cost', 13, 2)->nullable();
            $table->decimal('rr_qty', 13, 2)->nullable();
            $table->decimal('rr_conversion', 13, 2)->nullable();
            $table->string('return_type', 10)->nullable();
            $table->string('location', 20)->nullable();
            $table->string('supplier_code', 6)->nullable();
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
            $table->integer('rr_rec_no')->nullable();
            $table->decimal('scan_qty', 13, 2)->nullable();
            $table->decimal('scan_conversion', 7, 2)->nullable();
            $table->timestamps();

            $table->index(['debit_memo_id', 'line_number']);
            $table->index('item_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('debit_memo_items');
    }
};
