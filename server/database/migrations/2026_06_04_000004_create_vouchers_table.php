<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Accounts-payable voucher header — sourced from cn-db `acc.voucher`.
     *
     * Maps the meaningful AP fields; PowerBuilder form-state cruft
     * (`*_check_box`, `dummy`, `is_new`, `*_padalhan`, reverse/cancel audit)
     * is intentionally dropped. `is_posted` is normalized into `doc_status_id`.
     */
    public function up(): void
    {
        Schema::create('vouchers', function (Blueprint $table) {
            $table->id();
            $table->foreignId('doc_status_id')->nullable()->constrained('doc_statuses')->nullOnDelete();
            $table->bigInteger('legacy_voucher_no')->nullable()->unique();
            $table->foreignId('vendor_id')->nullable()->constrained()->nullOnDelete();
            $table->integer('legacy_vendor_id')->nullable();

            $table->date('date')->nullable();
            $table->time('time')->nullable();
            $table->string('voucher_type', 30)->nullable();
            $table->string('voucher_code', 10)->nullable();
            $table->text('particulars')->nullable();
            $table->text('particulars_ext')->nullable();
            $table->string('pay_to')->nullable();
            $table->string('address')->nullable();

            $table->decimal('amount', 13, 2)->nullable();
            $table->decimal('invoice_amount', 13, 2)->nullable();
            $table->decimal('deduction_amount', 13, 2)->nullable();
            $table->decimal('adjustment_amount', 13, 2)->nullable();
            $table->decimal('ewt_amount', 13, 2)->nullable();
            $table->string('invoice_no')->nullable();
            $table->string('po_no')->nullable();
            $table->bigInteger('journal_no')->nullable();

            // Check / disbursement
            $table->decimal('check_amount', 13, 2)->nullable();
            $table->string('check_no', 50)->nullable();
            $table->date('check_date')->nullable();
            $table->string('check_bank')->nullable();

            // Signatories (legacy name strings, not user FKs)
            $table->string('prepared_by')->nullable();
            $table->string('checked_by')->nullable();
            $table->string('approved_by')->nullable();
            $table->string('received_by')->nullable();
            $table->string('requested_by')->nullable();

            // Project / classification
            $table->string('project_id', 10)->nullable();
            $table->string('project_name')->nullable();
            $table->string('expense_id')->nullable();

            // Flags (legacy 'Y'/'N' chars)
            $table->string('is_expense', 1)->nullable();
            $table->string('has_ewt', 1)->nullable();
            $table->string('is_prepaid', 1)->nullable();
            $table->string('vouch_status', 1)->nullable();
            $table->date('date_posted')->nullable();
            $table->string('posted_by')->nullable();
            $table->date('date_cancelled')->nullable();
            $table->integer('printed_check')->nullable();

            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('updated_by')->nullable()->constrained('users')->nullOnDelete();
            $table->softDeletes();
            $table->timestamps();

            $table->index('doc_status_id');
            $table->index('vendor_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('vouchers');
    }
};
