<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('sales_invoices', function (Blueprint $table) {
            $table->id();
            $table->integer('legacy_doc_no')->unique();
            $table->date('doc_date')->nullable();
            $table->decimal('si_number', 11, 0)->nullable();
            $table->date('si_date')->nullable();
            $table->date('delivery_date')->nullable();
            $table->decimal('os_number', 11, 0)->nullable();
            $table->date('os_date')->nullable();
            $table->decimal('cr_number', 11, 0)->nullable();
            $table->date('cr_date')->nullable();
            $table->string('ref_no', 255)->nullable();
            $table->date('ref_date')->nullable();
            $table->tinyInteger('ref_type')->nullable();
            $table->string('location', 20)->nullable();
            $table->foreignId('customer_id')->nullable()->constrained();
            $table->string('company', 50)->nullable();
            $table->string('customer_group', 20)->nullable();
            $table->string('salesman_code', 20)->nullable();
            $table->string('vehicle', 15)->nullable();
            $table->string('vehicle_description', 30)->nullable();
            $table->decimal('terms', 8, 2)->nullable();
            $table->date('due_date')->nullable();
            $table->string('remarks', 100)->nullable();
            $table->decimal('gross_amount', 13, 2)->nullable();
            $table->smallInteger('discount_code')->nullable();
            $table->decimal('percent_discount_1', 13, 2)->nullable();
            $table->decimal('percent_discount_2', 13, 2)->nullable();
            $table->decimal('percent_discount_3', 13, 2)->nullable();
            $table->decimal('percent_discount_4', 13, 2)->nullable();
            $table->decimal('percent_discount_5', 13, 2)->nullable();
            $table->decimal('additional_discount', 13, 2)->nullable();
            $table->string('discount_tag', 10)->nullable();
            $table->decimal('item_amount', 13, 2)->nullable();
            $table->decimal('si_amount', 13, 2)->nullable();
            $table->decimal('si_vat', 13, 2)->nullable();
            $table->decimal('si_qty', 13, 2)->nullable();
            $table->decimal('si_cost', 13, 2)->nullable();
            $table->decimal('pay_amount', 13, 2)->nullable();
            $table->decimal('balance', 13, 2)->nullable();
            $table->decimal('return_amount', 13, 2)->nullable();
            $table->decimal('deposit_amount', 13, 2)->nullable();
            $table->decimal('return_cost', 13, 2)->nullable();
            $table->decimal('discount_amount', 13, 2)->nullable();
            $table->decimal('item_discount_amount', 13, 2)->nullable();
            $table->string('doc_status', 10)->nullable();
            $table->string('delivery_status', 20)->nullable();
            $table->string('pay_status', 10)->nullable();
            $table->string('pay_type', 10)->nullable();
            $table->decimal('pay_type_amount', 13, 2)->nullable();
            $table->string('pay_ref_no', 20)->nullable();
            $table->date('pay_ref_date')->nullable();
            $table->string('pay_reference', 30)->nullable();
            $table->integer('t6_doc')->nullable();
            $table->decimal('volume', 7, 2)->nullable();
            $table->string('volume_uom', 3)->nullable();
            $table->decimal('weight', 7, 2)->nullable();
            $table->string('weight_uom', 3)->nullable();
            $table->smallInteger('company_id_legacy')->nullable();
            $table->string('ar_do', 15)->nullable();
            $table->string('ar_code', 15)->nullable();
            $table->foreignId('ar_user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('ar_at')->nullable();
            $table->tinyInteger('scan_tag')->nullable();
            $table->string('tsix_type', 2)->nullable();
            $table->string('picker', 35)->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users');
            $table->foreignId('updated_by')->nullable()->constrained('users');
            $table->softDeletes();
            $table->string('cancelled_reason', 30)->nullable();
            $table->timestamps();

            $table->index('doc_date');
            $table->index('si_date');
            $table->index('si_number');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('sales_invoices');
    }
};
