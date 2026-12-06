<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('scan_van_invoices', function (Blueprint $table) {
            $table->id();
            $table->integer('legacy_doc_no')->unique();
            $table->integer('t6_doc')->nullable();
            $table->string('doc_type', 4)->nullable();
            $table->date('doc_date')->nullable();
            $table->foreignId('customer_id')->nullable()->constrained();
            $table->string('company', 50)->nullable();
            $table->string('salesman_code', 20)->nullable();
            $table->string('salesman', 30)->nullable();
            $table->string('location', 20)->nullable();
            $table->string('doc_status', 10)->nullable();
            $table->string('print_status', 20)->nullable();
            $table->string('del_status', 10)->nullable();
            $table->string('picker', 35)->nullable();
            $table->decimal('volume', 13, 2)->nullable();
            $table->string('uom_volume', 6)->nullable();
            $table->decimal('weight', 13, 2)->nullable();
            $table->string('uom_weight', 6)->nullable();
            $table->decimal('doc_amount', 13, 2)->nullable();
            $table->tinyInteger('scan_tag')->nullable();
            $table->string('tag', 1)->nullable();
            $table->string('area', 30)->nullable();
            $table->smallInteger('route')->nullable();
            $table->string('stat', 1)->nullable();
            $table->date('os_date')->nullable();
            $table->date('del_date')->nullable();
            $table->integer('si_number')->nullable();
            $table->date('si_date')->nullable();
            $table->string('ref_no', 15)->nullable();
            $table->date('ref_date')->nullable();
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
            $table->decimal('total_qty', 13, 2)->nullable();
            $table->decimal('total_amount', 13, 2)->nullable();
            $table->decimal('vs_qty', 13, 2)->nullable();
            $table->decimal('vs_price', 13, 2)->nullable();
            $table->decimal('vs_cost', 13, 2)->nullable();
            $table->decimal('pay_amount', 13, 2)->nullable();
            $table->decimal('balance', 13, 2)->nullable();
            $table->decimal('ret_amount', 13, 2)->nullable();
            $table->decimal('ret_cost', 13, 2)->nullable();
            $table->decimal('disc_amount', 13, 2)->nullable();
            $table->decimal('item_disc_amount', 13, 2)->nullable();
            $table->string('pay_status', 10)->nullable();
            $table->string('pay_type', 10)->nullable();
            $table->tinyInteger('print_type')->nullable();
            $table->tinyInteger('si_type')->nullable();
            $table->string('posted_by', 15)->nullable();
            $table->timestamp('posted_at')->nullable();
            $table->string('printed_by', 15)->nullable();
            $table->timestamp('printed_at')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users');
            $table->foreignId('updated_by')->nullable()->constrained('users');
            $table->softDeletes();
            $table->string('cancelled_reason', 30)->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('scan_van_invoices');
    }
};
