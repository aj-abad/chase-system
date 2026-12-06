<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Allocation of a cheque across the sales invoice(s) it pays. A cheque is
     * many-to-many with SIs (one cheque can cover several invoices; an invoice
     * can be paid by several cheques), so the link lives in its own table.
     * `si_number` is kept as a snapshot for rows whose SI could not be resolved
     * to a FK (mirrors ar_ledger_items).
     */
    public function up(): void
    {
        Schema::create('cheque_applications', function (Blueprint $table) {
            $table->id();
            $table->foreignId('cheque_id')->constrained('cheques')->cascadeOnDelete();
            $table->foreignId('sales_invoice_id')->nullable()->constrained('sales_invoices')->nullOnDelete();
            $table->string('si_number', 20)->nullable();
            $table->decimal('amount', 13, 2)->default(0);
            $table->timestamps();

            $table->index('sales_invoice_id');
            $table->index('cheque_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('cheque_applications');
    }
};
