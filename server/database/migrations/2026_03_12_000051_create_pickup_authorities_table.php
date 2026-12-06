<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('pickup_authorities', function (Blueprint $table) {
            $table->id();
            $table->integer('legacy_doc_no')->unique();
            $table->date('cm_date')->nullable();
            $table->integer('si_number')->nullable();
            $table->date('si_date')->nullable();
            $table->decimal('si_amount', 13, 2)->nullable();
            $table->string('ref_no', 15)->nullable();
            $table->date('ref_date')->nullable();
            $table->date('doc_date')->nullable();
            $table->foreignId('customer_id')->nullable()->constrained();
            $table->string('company', 50)->nullable();
            $table->string('customer_group', 20)->nullable();
            $table->date('due_date')->nullable();
            $table->string('salesman_code', 20)->nullable();
            $table->string('location', 20)->nullable();
            $table->string('doc_type', 10)->nullable();
            $table->string('doc_status', 15)->nullable();
            $table->string('pay_status', 10)->nullable();
            $table->decimal('volume', 13, 2)->nullable();
            $table->string('uom_volume', 6)->nullable();
            $table->decimal('weight', 13, 2)->nullable();
            $table->string('uom_weight', 6)->nullable();
            $table->string('posted_by', 15)->nullable();
            $table->timestamp('posted_at')->nullable();
            $table->string('printed_by', 15)->nullable();
            $table->timestamp('printed_at')->nullable();
            $table->tinyInteger('scan_tag')->nullable();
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
            $table->decimal('cm_amount', 13, 2)->nullable();
            $table->decimal('cm_vat', 13, 2)->nullable();
            $table->decimal('cm_qty', 13, 2)->nullable();
            $table->decimal('cm_cost', 13, 2)->nullable();
            $table->decimal('disc_amount', 13, 2)->nullable();
            $table->decimal('item_disc_amount', 13, 2)->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users');
            $table->foreignId('updated_by')->nullable()->constrained('users');
            $table->softDeletes();
            $table->string('cancelled_reason', 30)->nullable();
            $table->timestamps();

            $table->index('doc_date');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('pickup_authorities');
    }
};
