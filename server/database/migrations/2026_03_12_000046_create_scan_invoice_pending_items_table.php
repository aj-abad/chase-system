<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('scan_invoice_pending_items', function (Blueprint $table) {
            $table->id();
            $table->integer('legacy_doc_no');
            $table->integer('t6_doc')->nullable();
            $table->string('doc_type', 4)->nullable();
            $table->integer('doc_no')->nullable();
            $table->foreignId('customer_id')->nullable()->constrained();
            $table->string('company', 50)->nullable();
            $table->decimal('volume', 13, 2)->nullable();
            $table->string('uom_volume', 6)->nullable();
            $table->decimal('weight', 13, 2)->nullable();
            $table->string('uom_weight', 6)->nullable();
            $table->decimal('doc_amount', 13, 2)->nullable();
            $table->string('scan_tag', 2)->nullable();
            $table->string('tag', 1)->nullable();
            $table->string('area', 30)->nullable();
            $table->smallInteger('route')->nullable();
            $table->string('salesman_code', 20)->nullable();
            $table->string('salesman', 30)->nullable();
            $table->string('stat', 1)->nullable();
            $table->date('os_date')->nullable();
            $table->date('del_date')->nullable();
            $table->integer('si_number')->nullable();
            $table->date('si_date')->nullable();
            $table->string('ref_no', 15)->nullable();
            $table->date('ref_date')->nullable();
            $table->string('location', 20)->nullable();
            $table->string('customer_group', 20)->nullable();
            $table->string('vehicle', 15)->nullable();
            $table->string('vehicle_description', 30)->nullable();
            $table->string('terms', 20)->nullable();
            $table->date('due_date')->nullable();
            $table->string('remarks', 100)->nullable();
            $table->decimal('gross_amount', 13, 2)->nullable();
            $table->smallInteger('disc_code')->nullable();
            $table->decimal('pdisc_1', 7, 2)->nullable();
            $table->decimal('pdisc_2', 7, 2)->nullable();
            $table->decimal('pdisc_3', 7, 2)->nullable();
            $table->decimal('pdisc_4', 7, 2)->nullable();
            $table->decimal('pdisc_5', 7, 2)->nullable();
            $table->decimal('additional_disc', 7, 2)->nullable();
            $table->decimal('item_amount', 13, 2)->nullable();
            $table->decimal('os_amount', 13, 2)->nullable();
            $table->decimal('os_vat', 13, 2)->nullable();
            $table->decimal('os_qty', 13, 2)->nullable();
            $table->decimal('os_cost', 13, 2)->nullable();
            $table->decimal('pay_amount', 13, 2)->nullable();
            $table->decimal('balance', 13, 2)->nullable();
            $table->decimal('ret_amount', 13, 2)->nullable();
            $table->decimal('ret_cost', 13, 2)->nullable();
            $table->decimal('disc_amount', 13, 2)->nullable();
            $table->decimal('item_disc_amount', 13, 2)->nullable();
            $table->string('doc_status', 10)->nullable();
            $table->string('del_status', 10)->nullable();
            $table->string('pay_status', 10)->nullable();
            $table->string('pay_type', 10)->nullable();
            $table->tinyInteger('print_type')->nullable();
            $table->tinyInteger('si_type')->nullable();
            $table->integer('line_number')->nullable();
            $table->foreignId('item_id')->nullable()->constrained();
            $table->string('item_description', 35)->nullable();
            $table->decimal('qty', 13, 2)->nullable();
            $table->string('uom', 6)->nullable();
            $table->decimal('conversion', 7, 2)->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users');
            $table->timestamp('legacy_created_at')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('scan_invoice_pending_items');
    }
};
