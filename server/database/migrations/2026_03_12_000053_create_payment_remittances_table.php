<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('payment_remittances', function (Blueprint $table) {
            $table->id();
            $table->integer('legacy_doc_no')->unique();
            $table->string('rs_type', 20)->nullable();
            $table->date('pr_date')->nullable();
            $table->integer('ref_no')->nullable();
            $table->date('ref_date')->nullable();
            $table->integer('arl_no')->nullable();
            $table->date('arl_date')->nullable();
            $table->string('salesman_code', 20)->nullable();
            $table->string('salesman_name', 30)->nullable(); // free-text snapshot (kept; not normalized away)
            $table->string('ar_manager_code', 15)->nullable();
            $table->string('ar_manager_name', 30)->nullable();
            $table->decimal('pr_amount', 13, 2)->nullable();
            $table->decimal('cash', 13, 2)->nullable();
            $table->decimal('cheque', 13, 2)->nullable();
            $table->decimal('ar_amount', 13, 2)->nullable();
            $table->decimal('ar_collection', 13, 2)->nullable();
            $table->decimal('return_amount', 13, 2)->nullable();
            $table->string('doc_status', 10)->nullable();
            $table->string('transaction_type', 10)->nullable();
            $table->integer('deposit_doc_no')->nullable();
            $table->boolean('deposit_tag')->default(false);
            $table->date('deposit_date')->nullable();
            $table->string('deposit_account', 20)->nullable();
            $table->integer('denom_1000')->nullable();
            $table->integer('denom_500')->nullable();
            $table->integer('denom_200')->nullable();
            $table->integer('denom_100')->nullable();
            $table->integer('denom_50')->nullable();
            $table->integer('denom_20')->nullable();
            $table->decimal('denom_coins', 13, 2)->nullable();
            $table->integer('denom_10')->nullable();
            $table->integer('denom_5')->nullable();
            $table->integer('denom_1')->nullable();
            $table->integer('denom_cents')->nullable();
            $table->string('remarks', 100)->nullable();
            $table->string('posted_by', 15)->nullable();
            $table->timestamp('posted_at')->nullable();
            $table->string('printed_by', 15)->nullable();
            $table->timestamp('printed_at')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users');
            $table->foreignId('updated_by')->nullable()->constrained('users');
            $table->softDeletes();
            $table->string('cancelled_reason', 30)->nullable();
            $table->timestamps();

            $table->index('pr_date');

        });

        // Deferred FK: ar_payments.remittance_id is defined when ar_payments is
        // created (earlier), but its FK can only be added once this table exists.
        Schema::table('ar_payments', function (Blueprint $table) {
            $table->foreign('remittance_id')->references('id')->on('payment_remittances')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('payment_remittances');
    }
};
