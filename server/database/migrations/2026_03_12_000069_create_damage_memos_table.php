<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('damage_memos', function (Blueprint $table) {
            $table->id();
            $table->integer('legacy_doc_no')->unique();
            $table->date('doc_date')->nullable();
            $table->string('location', 20)->nullable();
            $table->string('doc_status', 10)->nullable();
            $table->string('remarks', 100)->nullable();

            // Supplier (replaces customer; damage memos are supplier-facing)
            $table->foreignId('supplier_id')->nullable()->constrained();
            $table->string('supplier_name', 50)->nullable();

            // RR / reference
            $table->integer('rr_no')->nullable();
            $table->date('rr_date')->nullable();
            $table->decimal('rr_amount', 13, 2)->nullable();
            $table->string('ref_no', 15)->nullable();
            $table->date('ref_date')->nullable();

            // Amounts & discounts
            $table->decimal('gross_amount', 13, 2)->nullable();
            $table->smallInteger('discount_code')->nullable();
            $table->decimal('percent_discount_1', 13, 2)->nullable();
            $table->decimal('percent_discount_2', 13, 2)->nullable();
            $table->decimal('percent_discount_3', 13, 2)->nullable();
            $table->decimal('percent_discount_4', 13, 2)->nullable();
            $table->decimal('percent_discount_5', 13, 2)->nullable();
            $table->decimal('additional_discount', 13, 2)->nullable();

            $table->decimal('item_amount', 13, 2)->nullable();
            $table->decimal('dm_amount', 13, 2)->nullable();
            $table->decimal('dm_vat', 13, 2)->nullable();
            $table->decimal('dm_qty', 13, 2)->nullable();
            $table->decimal('dm_cost', 13, 2)->nullable();

            $table->decimal('discount_amount', 13, 2)->nullable();
            $table->decimal('item_discount_amount', 13, 2)->nullable();

            // Document type / pay / pick
            $table->string('doc_type', 20)->nullable();
            $table->string('pay_status', 10)->nullable();
            $table->decimal('pick_amount', 13, 2)->nullable();
            $table->decimal('pick_qty', 13, 2)->nullable();

            // Posting / printing audit
            $table->string('posted_by', 15)->nullable();
            $table->timestamp('posted_at')->nullable();
            $table->string('printed_by', 15)->nullable();
            $table->timestamp('printed_at')->nullable();

            $table->foreignId('created_by')->nullable()->constrained('users');
            $table->foreignId('updated_by')->nullable()->constrained('users');
            $table->softDeletes();
            $table->string('cancelled_reason', 30)->nullable();
            $table->timestamps();

            $table->index('doc_date');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('damage_memos');
    }
};
