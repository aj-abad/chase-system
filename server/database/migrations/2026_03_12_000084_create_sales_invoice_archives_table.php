<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('sales_invoice_archives', function (Blueprint $table) {
            $table->id();
            $table->integer('legacy_doc_no')->nullable();
            $table->date('doc_date')->nullable();
            $table->date('si_date')->nullable();
            $table->integer('si_number')->nullable();
            $table->date('del_date')->nullable();
            $table->integer('os_no')->nullable();
            $table->date('os_date')->nullable();
            $table->integer('cr_no')->nullable();
            $table->date('cr_date')->nullable();
            $table->string('ref_no', 255)->nullable();
            $table->date('ref_date')->nullable();
            $table->string('ref_type', 4)->nullable();
            $table->string('location', 20)->nullable();
            $table->foreignId('customer_id')->nullable()->constrained();
            $table->string('company', 50)->nullable();
            $table->string('customer_group', 20)->nullable();
            $table->string('salesman_code', 20)->nullable();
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
            $table->string('disc_tag', 10)->nullable();
            $table->decimal('item_amount', 13, 2)->nullable();
            $table->decimal('si_amount', 13, 2)->nullable();
            $table->decimal('si_vat', 13, 2)->nullable();
            $table->decimal('si_qty', 13, 2)->nullable();
            $table->decimal('si_cost', 13, 2)->nullable();
            $table->decimal('pay_amount', 13, 2)->nullable();
            $table->decimal('balance', 13, 2)->nullable();
            $table->decimal('ret_amount', 13, 2)->nullable();
            $table->decimal('dep_amount', 13, 2)->nullable();
            $table->decimal('ret_cost', 13, 2)->nullable();
            $table->decimal('disc_amount', 13, 2)->nullable();
            $table->decimal('item_disc_amount', 13, 2)->nullable();
            $table->string('doc_status', 10)->nullable();
            $table->string('del_status', 10)->nullable();
            $table->string('pay_status', 10)->nullable();
            $table->string('pay_type', 10)->nullable();
            $table->decimal('pay_type_amount', 13, 2)->nullable();
            $table->string('pay_ref_no', 20)->nullable();
            $table->date('pay_ref_date')->nullable();
            $table->string('pay_reference', 50)->nullable();
            $table->integer('t6_doc')->nullable();
            $table->decimal('volume', 13, 2)->nullable();
            $table->string('uom_volume', 6)->nullable();
            $table->decimal('weight', 13, 2)->nullable();
            $table->string('uom_weight', 6)->nullable();
            $table->boolean('com_self')->default(false);
            $table->foreignId('created_by')->nullable()->constrained('users');
            $table->foreignId('updated_by')->nullable()->constrained('users');
            $table->string('posted_by', 15)->nullable();
            $table->timestamp('posted_at')->nullable();
            $table->string('printed_by', 15)->nullable();
            $table->timestamp('printed_at')->nullable();
            $table->timestamps();
            $table->softDeletes();
            $table->string('cancelled_reason', 30)->nullable();
            $table->string('ar_doc_no', 30)->nullable();
            $table->string('ar_user', 15)->nullable();
            $table->timestamp('ar_at')->nullable();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('sales_invoice_archives');
    }
};
