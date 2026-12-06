<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('scan_invoice_outstandings', function (Blueprint $table) {
            $table->id();
            $table->string('source_table', 10)->nullable();
            $table->integer('legacy_doc_no');
            $table->integer('doc_no')->nullable();
            $table->date('si_date')->nullable();
            $table->string('customer_code', 15)->nullable();
            $table->integer('line_number')->nullable();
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
            $table->decimal('os_qty', 13, 2)->nullable();
            $table->decimal('os_conversion', 7, 2)->nullable();
            $table->decimal('ret_qty', 13, 2)->nullable();
            $table->decimal('ret_conversion', 7, 2)->nullable();
            $table->decimal('scan_qty', 13, 2)->nullable();
            $table->decimal('scan_conversion', 7, 2)->nullable();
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
            $table->string('location', 20)->nullable();
            $table->string('tr_type', 1)->nullable();
            $table->decimal('weight', 13, 2)->nullable();
            $table->string('tag', 1)->nullable();
            $table->boolean('process_tag')->default(false);
            $table->integer('t6_doc')->nullable();
            $table->string('doc_type', 4)->nullable();
            $table->string('list_tag', 1)->nullable();
            $table->decimal('scanned_qty', 13, 2)->nullable();
            $table->string('stat', 1)->nullable();
            $table->string('disc_tag', 10)->nullable();
            $table->string('disc_str', 20)->nullable();
            $table->string('salesman_code', 15)->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('scan_invoice_outstandings');
    }
};
