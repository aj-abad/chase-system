<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('van_loadings', function (Blueprint $table) {
            $table->id();
            $table->integer('legacy_doc_no')->nullable()->unique();
            $table->integer('t6_doc')->nullable();
            $table->string('doc_type', 4)->nullable();
            $table->string('status', 10)->default('OPEN');
            $table->string('print_status', 20)->nullable();
            $table->string('delivery_status', 20)->nullable();
            $table->string('salesman_code', 15)->nullable();
            $table->string('salesman_name', 50)->nullable();
            $table->string('picker', 35)->nullable();
            $table->decimal('volume', 7, 2)->nullable();
            $table->string('volume_uom', 3)->nullable();
            $table->decimal('weight', 13, 2)->nullable();
            $table->string('weight_uom', 3)->nullable();
            $table->decimal('doc_amount', 13, 2)->default(0);
            $table->string('scan_tag', 2)->nullable();
            $table->string('area', 30)->nullable();
            $table->smallInteger('route')->nullable();
            $table->string('salesman_route_code', 20)->nullable();
            $table->string('salesman_route_name', 30)->nullable();
            $table->date('os_date')->nullable();
            $table->date('delivery_date')->nullable();
            $table->integer('si_no')->nullable();
            $table->date('si_date')->nullable();
            $table->string('ref_no', 15)->nullable();
            $table->date('ref_date')->nullable();
            $table->string('location', 20)->nullable();
            $table->string('customer_group', 20)->nullable();
            $table->string('vehicle', 15)->nullable();
            $table->string('vehicle_desc', 30)->nullable();
            $table->decimal('terms', 5, 2)->nullable();
            $table->date('due_date')->nullable();
            $table->string('remarks', 100)->nullable();
            $table->decimal('gross_amount', 13, 2)->default(0);
            $table->smallInteger('discount_code')->nullable();
            $table->decimal('pdisc_1', 13, 2)->nullable();
            $table->decimal('pdisc_2', 13, 2)->nullable();
            $table->decimal('pdisc_3', 13, 2)->nullable();
            $table->decimal('pdisc_4', 13, 2)->nullable();
            $table->decimal('pdisc_5', 13, 2)->nullable();
            $table->decimal('additional_disc', 13, 2)->nullable();
            $table->decimal('item_amount', 13, 2)->default(0);
            $table->decimal('loaded_qty', 13, 2)->default(0);
            $table->decimal('loaded_value', 13, 2)->default(0);
            $table->decimal('loaded_cost', 13, 2)->default(0);
            $table->decimal('sold_qty', 13, 2)->default(0);
            $table->decimal('sold_value', 13, 2)->default(0);
            $table->decimal('pay_amount', 13, 2)->default(0);
            $table->decimal('balance', 13, 2)->default(0);
            $table->decimal('return_amount', 13, 2)->default(0);
            $table->decimal('return_cost', 13, 2)->default(0);
            $table->decimal('discount_amount', 13, 2)->default(0);
            $table->decimal('item_disc_amount', 13, 2)->default(0);
            $table->string('pay_status', 10)->nullable();
            $table->string('pay_type', 10)->nullable();
            $table->smallInteger('si_type')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users');
            $table->foreignId('updated_by')->nullable()->constrained('users');
            $table->string('posted_by', 15)->nullable();
            $table->timestamp('posted_at')->nullable();
            $table->string('printed_by', 15)->nullable();
            $table->timestamp('printed_at')->nullable();
            $table->softDeletes();
            $table->string('cancelled_reason', 30)->nullable();
            $table->timestamps();

            $table->index('status');
            $table->index('delivery_date');
            $table->index('salesman_code');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('van_loadings');
    }
};
