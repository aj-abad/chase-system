<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * AP vendor invoice / bill — sourced from cn-db `acc.invoice`.
     * The bill between a vendor and the voucher that pays it
     * (avg ~2.7 invoices per voucher; both FKs verified 100%).
     */
    public function up(): void
    {
        Schema::create('vendor_invoices', function (Blueprint $table) {
            $table->id();
            $table->integer('legacy_invoice_id')->nullable()->unique();
            $table->foreignId('vendor_id')->nullable()->constrained()->nullOnDelete();
            $table->integer('legacy_vendor_id')->nullable();
            $table->foreignId('voucher_id')->nullable()->constrained()->nullOnDelete();
            $table->bigInteger('legacy_voucher_no')->nullable();
            $table->foreignId('company_id')->nullable()->constrained('acc_companies')->nullOnDelete();
            $table->integer('legacy_company_id')->nullable();
            $table->string('invoice_no')->nullable();
            $table->string('parent_invoice_no')->nullable();
            $table->string('term_code', 30)->nullable();
            $table->string('is_paid', 1)->nullable();
            $table->date('trans_date')->nullable();
            $table->date('invoice_date')->nullable();
            $table->date('accounting_date')->nullable();
            $table->date('due_date')->nullable();
            $table->decimal('amount', 15, 2)->nullable();
            $table->decimal('discount', 15, 2)->nullable();
            $table->decimal('discrepancy', 15, 2)->nullable();
            $table->decimal('net_amount', 15, 2)->nullable();
            $table->decimal('ewt_amount', 15, 2)->nullable();
            $table->string('is_ewt', 1)->nullable();
            $table->string('is_manual', 1)->nullable();
            $table->string('is_recon', 1)->nullable();
            $table->timestamps();
            $table->index('vendor_id');
            $table->index('voucher_id');
            $table->index('invoice_no');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('vendor_invoices');
    }
};
