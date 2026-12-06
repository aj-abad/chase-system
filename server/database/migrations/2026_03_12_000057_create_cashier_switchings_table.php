<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('cashier_switchings', function (Blueprint $table) {
            $table->id();
            $table->integer('legacy_doc_no')->nullable();
            $table->foreignId('customer_id')->nullable()->constrained('customers');
            $table->string('doc_status', 10)->nullable();
            $table->date('doc_date')->nullable();
            $table->string('withdrawn_type', 10)->nullable();
            $table->string('replacement_type', 10)->nullable();
            $table->decimal('withdrawn_amount', 13, 2)->nullable();
            $table->string('withdrawn_check_no', 20)->nullable();
            $table->date('withdrawn_check_date')->nullable();
            $table->string('withdrawn_bank', 50)->nullable();
            $table->string('withdrawn_check_class', 10)->nullable();
            $table->decimal('replacement_amount', 13, 2)->nullable();
            $table->string('replacement_check_no', 20)->nullable();
            $table->date('replacement_check_date')->nullable();
            $table->string('replacement_bank', 50)->nullable();
            $table->string('replacement_check_class', 10)->nullable();
            $table->string('replacement_deposit_account', 20)->nullable();
            $table->integer('deposit_doc_no')->nullable();
            $table->date('deposit_date')->nullable();
            $table->string('remarks', 100)->nullable();
            $table->string('cancelled_reason', 30)->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users');
            $table->foreignId('updated_by')->nullable()->constrained('users');
            $table->string('posted_by', 15)->nullable();
            $table->timestamp('posted_at')->nullable();
            $table->string('printed_by', 15)->nullable();
            $table->timestamp('printed_at')->nullable();
            $table->softDeletes();
            $table->timestamps();

        });
    }

    public function down(): void
    {
        Schema::dropIfExists('cashier_switchings');
    }
};
