<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('ar_ledger_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('ar_ledger_id')->constrained()->cascadeOnDelete();
            $table->integer('si_number');
            $table->foreignId('sales_invoice_id')->nullable()->constrained()->nullOnDelete();
            $table->date('doc_date')->nullable();
            $table->date('si_date')->nullable();
            $table->string('customer_code', 15)->nullable();
            $table->string('company', 50)->nullable();
            $table->string('salesman_code', 20)->nullable();
            $table->string('remarks', 100)->nullable();
            $table->decimal('si_amount', 13, 2)->nullable();
            $table->decimal('si_vat', 13, 2)->nullable();
            $table->decimal('si_qty', 13, 2)->nullable();
            $table->decimal('si_cost', 13, 2)->nullable();
            $table->tinyInteger('p_tag')->nullable();
            $table->decimal('return_amount', 13, 2)->nullable();
            $table->decimal('pay_amount', 13, 2)->nullable();
            $table->decimal('balance', 13, 2)->nullable();
            $table->string('pay_status', 10)->nullable();
            $table->string('pay_type', 10)->nullable();
            $table->decimal('pay_type_amount', 13, 2)->nullable();
            $table->string('pay_ref_no', 20)->nullable();
            $table->date('pay_ref_date')->nullable();
            $table->string('pay_reference', 30)->nullable();
            $table->string('ar_do', 15)->nullable();
            $table->string('ar_user', 15)->nullable();
            $table->date('ar_date')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users');
            $table->foreignId('updated_by')->nullable()->constrained('users');
            $table->softDeletes();
            $table->string('cancelled_reason', 30)->nullable();
            $table->timestamps();

            $table->index(['ar_ledger_id', 'si_number']);
            $table->index('customer_code');
            $table->index('si_number');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('ar_ledger_items');
    }
};
