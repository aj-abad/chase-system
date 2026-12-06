<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('picklists', function (Blueprint $table) {
            $table->id();
            $table->integer('legacy_doc_no')->nullable()->unique();

            $table->date('picklist_date')->nullable();
            $table->date('delivery_date')->nullable();
            $table->string('picklist_type', 10); // GROUP or MANUAL
            $table->smallInteger('si_type')->nullable(); // 1=MERGE, 2=PER_OS

            // Customer (for MANUAL mode)
            $table->foreignId('customer_id')->nullable()->constrained();
            $table->string('route_label', 50)->nullable();
            $table->string('customer_group', 20)->nullable();

            // Team / vehicle
            $table->string('salesman_code', 20)->nullable();
            $table->string('vehicle', 15)->nullable();
            $table->string('vehicle_description', 30)->nullable();
            $table->string('picker', 35)->nullable();

            // Terms
            $table->decimal('terms', 5, 2)->nullable();
            $table->date('due_date')->nullable();

            // Financial summary
            $table->decimal('gross_amount', 13, 2)->nullable();
            $table->smallInteger('discount_code')->default(1);
            $table->decimal('percent_discount_1', 13, 2)->nullable();
            $table->decimal('percent_discount_2', 13, 2)->nullable();
            $table->decimal('percent_discount_3', 13, 2)->nullable();
            $table->decimal('percent_discount_4', 13, 2)->nullable();
            $table->decimal('percent_discount_5', 13, 2)->nullable();
            $table->decimal('additional_discount', 13, 2)->nullable();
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

            // Status
            $table->string('doc_status', 10)->nullable();
            $table->string('delivery_status', 20)->nullable();
            $table->string('pay_status', 10)->nullable();
            $table->string('pay_type', 10)->nullable();

            // Dimensions
            $table->decimal('volume', 11, 2)->nullable();
            $table->string('volume_uom', 3)->nullable();
            $table->decimal('weight', 11, 2)->nullable();
            $table->string('weight_uom', 3)->nullable();

            $table->string('remarks', 100)->nullable();
            $table->boolean('scan_tag')->nullable()->default(true);

            // Audit
            $table->foreignId('created_by')->nullable()->constrained('users');
            $table->foreignId('updated_by')->nullable()->constrained('users');
            $table->timestamp('posted_at')->nullable();
            $table->string('posted_by', 15)->nullable();
            $table->timestamp('printed_at')->nullable();
            $table->string('printed_by', 15)->nullable();
            $table->string('cancelled_reason', 30)->nullable();
            $table->timestamps();

            $table->index('picklist_date');
            $table->index('doc_status');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('picklists');
    }
};
