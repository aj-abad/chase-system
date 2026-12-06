<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('purchase_orders', function (Blueprint $table) {
            $table->id();
            $table->integer('legacy_doc_no')->unique();
            $table->date('doc_date')->nullable();
            $table->string('ref_no', 15)->nullable();
            $table->date('ref_date')->nullable();
            $table->string('location', 20)->nullable();
            $table->string('branch_code', 3)->nullable();
            $table->string('branch_description', 40)->nullable();
            $table->string('doc_status', 10)->nullable();
            $table->string('delivery_status', 20)->nullable();
            $table->string('payment_terms', 10)->nullable();
            $table->string('pay_status', 10)->nullable();
            $table->string('remarks', 100)->nullable();
            $table->foreignId('supplier_id')->nullable()->constrained();
            $table->string('supplier_name', 40)->nullable();
            $table->date('delivery_date')->nullable();
            $table->date('cancel_date')->nullable();
            $table->decimal('terms', 5, 1)->nullable();
            $table->decimal('po_amount', 13, 2)->nullable();
            $table->decimal('po_vat', 13, 2)->nullable();
            $table->decimal('po_qty', 13, 2)->nullable();
            $table->integer('rr_no')->nullable();
            $table->date('rr_date')->nullable();
            $table->decimal('rr_amount', 13, 2)->nullable();
            $table->decimal('rr_qty', 13, 2)->nullable();
            $table->decimal('item_amount', 13, 2)->nullable();
            $table->decimal('item_add_amount', 13, 2)->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users');
            $table->foreignId('updated_by')->nullable()->constrained('users');
            $table->string('posted_by', 15)->nullable();
            $table->timestamp('posted_at')->nullable();
            $table->string('printed_by', 15)->nullable();
            $table->timestamp('printed_at')->nullable();
            $table->softDeletes();
            $table->string('cancelled_reason', 30)->nullable();
            $table->timestamps();

            $table->index('doc_date');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('purchase_orders');
    }
};
