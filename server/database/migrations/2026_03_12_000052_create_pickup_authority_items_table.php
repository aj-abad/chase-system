<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('pickup_authority_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('pickup_authority_id')->constrained()->cascadeOnDelete();
            $table->date('cm_date')->nullable();
            $table->decimal('si_number', 11, 0)->nullable();
            $table->date('si_date')->nullable();
            $table->string('customer_code', 15)->nullable();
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
            $table->tinyInteger('disc_code')->nullable();
            $table->decimal('disc_1', 7, 2)->nullable();
            $table->decimal('disc_2', 7, 2)->nullable();
            $table->decimal('disc_3', 7, 2)->nullable();
            $table->decimal('disc_4', 7, 2)->nullable();
            $table->decimal('disc_5', 7, 2)->nullable();
            $table->decimal('disc_amount', 13, 2)->nullable();
            $table->decimal('disc_total', 13, 2)->nullable();
            $table->decimal('net_cost', 13, 2)->nullable();
            $table->decimal('unit_net_cost', 13, 2)->nullable();
            $table->decimal('si_qty', 13, 2)->nullable();
            $table->decimal('si_conversion', 7, 2)->nullable();
            $table->string('ret_type', 20)->nullable();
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
            $table->decimal('scan_qty', 13, 2)->nullable();
            $table->decimal('scan_conversion', 7, 2)->nullable();
            $table->string('tag', 1)->nullable();
            $table->boolean('process_tag')->default(false);
            $table->integer('si_rec_no')->nullable();
            $table->decimal('volume', 13, 2)->nullable();
            $table->string('uom_volume', 6)->nullable();
            $table->decimal('weight', 13, 2)->nullable();
            $table->string('uom_weight', 6)->nullable();
            $table->timestamps();

            $table->index(['pickup_authority_id', 'line_number']);
            $table->index('item_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('pickup_authority_items');
    }
};
