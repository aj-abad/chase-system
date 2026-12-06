<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('van_loading_lines', function (Blueprint $table) {
            $table->id();
            $table->foreignId('van_loading_id')->constrained()->cascadeOnDelete();
            $table->string('doc_type', 4)->nullable();
            $table->string('salesman_code', 15)->nullable();
            $table->string('list_tag', 1)->nullable();
            $table->string('tag', 1)->nullable();
            $table->integer('line_number');
            $table->foreignId('item_id')->nullable()->constrained();
            $table->string('item_description', 35)->nullable();
            $table->decimal('qty', 13, 2)->default(0);
            $table->decimal('scanned_qty', 13, 2)->default(0);
            $table->string('uom', 6)->nullable();
            $table->decimal('conversion', 7, 2)->default(1);
            $table->decimal('price', 13, 2)->default(0);
            $table->decimal('amount', 13, 2)->default(0);
            $table->decimal('gross', 13, 2)->default(0);
            $table->decimal('van_unit_price', 13, 2)->default(0);
            $table->decimal('van_invoice_price', 13, 2)->default(0);
            $table->decimal('van_unit_cost', 13, 2)->default(0);
            $table->decimal('van_invoice_cost', 13, 2)->default(0);
            $table->decimal('vat', 13, 2)->nullable();
            $table->string('ord_uom', 6)->nullable();
            $table->decimal('ord_conv', 7, 2)->nullable();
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
            $table->decimal('disc_1', 13, 2)->nullable();
            $table->decimal('disc_2', 13, 2)->nullable();
            $table->decimal('disc_3', 13, 2)->nullable();
            $table->decimal('disc_4', 13, 2)->nullable();
            $table->decimal('disc_5', 13, 2)->nullable();
            $table->decimal('disc_amount', 13, 2)->nullable();
            $table->string('disc_tag', 10)->nullable();
            $table->string('disc_str', 20)->nullable();
            $table->timestamps();

            $table->index(['van_loading_id', 'line_number']);
            $table->index('item_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('van_loading_lines');
    }
};
