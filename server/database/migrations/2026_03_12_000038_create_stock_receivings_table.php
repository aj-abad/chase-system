<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('stock_receivings', function (Blueprint $table) {
            $table->id();
            $table->integer('legacy_doc_no')->unique();
            $table->date('rr_date')->nullable();
            $table->integer('po_number')->nullable();
            $table->date('po_date')->nullable();
            $table->decimal('po_qty', 13, 2)->nullable();
            $table->string('ref_no', 20)->nullable();
            $table->date('ref_date')->nullable();
            $table->tinyInteger('ref_type')->nullable();
            $table->string('location', 20)->nullable();
            $table->foreignId('supplier_id')->nullable()->constrained();
            $table->string('supplier_name', 40)->nullable();
            $table->decimal('terms', 8, 2)->nullable();
            $table->string('remarks', 100)->nullable();
            $table->decimal('rr_amount', 13, 2)->nullable();
            $table->decimal('rr_vat', 13, 2)->nullable();
            $table->decimal('rr_qty', 13, 2)->nullable();
            $table->decimal('po_amount', 13, 2)->nullable();
            $table->decimal('pay_amount', 13, 2)->nullable();
            $table->decimal('return_amount', 13, 2)->nullable();
            $table->decimal('item_amount', 13, 2)->nullable();
            $table->decimal('item_add_amount', 13, 2)->nullable();
            $table->string('doc_status', 10)->nullable();
            $table->string('delivery_status', 20)->nullable();
            $table->string('pay_term', 10)->nullable();
            $table->string('pay_status', 10)->nullable();
            $table->string('doc_type', 15)->nullable();
            $table->tinyInteger('vat_type')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users');
            $table->foreignId('updated_by')->nullable()->constrained('users');
            $table->softDeletes();
            $table->string('cancelled_reason', 30)->nullable();
            $table->timestamps();

            $table->index('rr_date');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('stock_receivings');
    }
};
