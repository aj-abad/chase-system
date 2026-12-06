<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('payment_remittance_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('payment_remittance_id')->constrained()->cascadeOnDelete();
            $table->integer('line_number');
            $table->date('pr_date')->nullable();
            $table->string('payment_type', 10)->nullable();
            $table->string('payment_code', 8)->nullable();
            $table->decimal('si_number', 11, 0)->nullable();
            $table->decimal('amount', 13, 2)->nullable();
            $table->string('ref_no', 10)->nullable();
            $table->string('bank', 50)->nullable();
            $table->string('account_no', 20)->nullable();
            $table->string('account_name', 50)->nullable();
            $table->string('check_no', 20)->nullable();
            $table->date('check_date')->nullable();
            $table->date('entry_date')->nullable();
            $table->string('customer_code', 15)->nullable();
            $table->string('company', 50)->nullable();
            $table->integer('deposit_doc_no')->nullable();
            $table->date('deposit_date')->nullable();
            $table->string('deposit_account', 20)->nullable();
            $table->boolean('deposit_tag')->default(false);
            $table->string('deposit_remarks', 20)->nullable();
            $table->integer('denom_1000')->nullable();
            $table->integer('denom_500')->nullable();
            $table->integer('denom_200')->nullable();
            $table->integer('denom_100')->nullable();
            $table->integer('denom_50')->nullable();
            $table->integer('denom_20')->nullable();
            $table->decimal('denom_coins', 13, 2)->nullable();
            $table->decimal('payment_1', 13, 2)->nullable();
            $table->decimal('payment_2', 13, 2)->nullable();
            $table->decimal('payment_3', 13, 2)->nullable();
            $table->decimal('payment_4', 13, 2)->nullable();
            $table->decimal('payment_5', 13, 2)->nullable();
            $table->integer('payment_count')->nullable();
            $table->decimal('return_amount', 13, 2)->nullable();
            $table->boolean('payment_tag')->default(false);
            $table->string('tag', 1)->nullable();
            $table->boolean('process_tag')->default(false);
            $table->timestamps();

            $table->index(['payment_remittance_id', 'line_number']);

        });
    }

    public function down(): void
    {
        Schema::dropIfExists('payment_remittance_items');
    }
};
