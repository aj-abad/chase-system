<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('credit_memos', function (Blueprint $table) {
            $table->id();
            $table->integer('legacy_doc_no')->unique();
            $table->date('cm_date')->nullable();
            $table->integer('si_number')->nullable();
            $table->date('si_date')->nullable();
            $table->decimal('si_amount', 13, 2)->nullable();
            $table->string('ref_no', 15)->nullable();
            $table->date('ref_date')->nullable();
            $table->string('location', 20)->nullable();
            $table->foreignId('customer_id')->nullable()->constrained();
            $table->string('company', 50)->nullable();
            $table->string('customer_group', 20)->nullable();
            $table->string('salesman_code', 20)->nullable();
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
            $table->decimal('item_amount', 13, 2)->nullable();
            $table->decimal('cm_amount', 13, 2)->nullable();
            $table->decimal('cm_vat', 13, 2)->nullable();
            $table->decimal('cm_qty', 13, 2)->nullable();
            $table->decimal('cm_cost', 13, 2)->nullable();
            $table->decimal('total_charge', 13, 2)->nullable();
            $table->decimal('discount_amount', 13, 2)->nullable();
            $table->decimal('item_discount_amount', 13, 2)->nullable();
            $table->string('doc_status', 10)->nullable();
            $table->string('doc_type', 20)->nullable();
            $table->string('pay_status', 10)->nullable();
            $table->tinyInteger('scan_tag')->nullable();
            $table->integer('t6_doc')->nullable();
            $table->decimal('volume', 7, 2)->nullable();
            $table->string('volume_uom', 3)->nullable();
            $table->decimal('weight', 7, 2)->nullable();
            $table->string('weight_uom', 3)->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users');
            $table->foreignId('updated_by')->nullable()->constrained('users');
            $table->softDeletes();
            $table->string('cancelled_reason', 30)->nullable();
            $table->timestamps();

            $table->index('cm_date');
            $table->index('si_number');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('credit_memos');
    }
};
