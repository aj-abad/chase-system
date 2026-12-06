<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('ar_payments', function (Blueprint $table) {
            $table->id();
            $table->integer('legacy_doc_no')->unique();
            $table->date('doc_date')->nullable();
            $table->date('delivery_date')->nullable();
            $table->integer('arl_doc')->nullable();
            $table->integer('rs_doc')->nullable();
            $table->decimal('amount_arl', 13, 2)->nullable();
            $table->decimal('amount_rs', 13, 2)->nullable();
            $table->decimal('amount_paid', 13, 2)->nullable();
            $table->decimal('amount_ar', 13, 2)->nullable();
            $table->decimal('rs_cash', 13, 2)->nullable();
            $table->decimal('rs_check', 13, 2)->nullable();
            $table->decimal('pay_cash', 13, 2)->nullable();
            $table->decimal('pay_check', 13, 2)->nullable();
            $table->decimal('pay_cm', 13, 2)->nullable();
            $table->decimal('pay_cn', 13, 2)->nullable();
            $table->smallInteger('ar_count')->nullable();
            $table->integer('si_count')->nullable();
            $table->integer('paid_count')->nullable();
            $table->smallInteger('check_count')->nullable();
            $table->decimal('offset_cash', 13, 2)->nullable();
            $table->decimal('offset_check', 13, 2)->nullable();
            $table->decimal('offset_total', 13, 2)->nullable();
            $table->string('collector_code', 15)->nullable();
            $table->string('ao_code', 15)->nullable();
            $table->string('posted_by', 15)->nullable();
            $table->timestamp('posted_at')->nullable();
            $table->foreignId('ar_ledger_id')->nullable()->constrained('ar_ledgers')->nullOnDelete();
            // FK added in create_payment_remittances_table (that table is created later).
            $table->foreignId('remittance_id')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users');
            $table->foreignId('updated_by')->nullable()->constrained('users');
            $table->softDeletes();
            $table->string('cancelled_reason', 30)->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('ar_payments');
    }
};
