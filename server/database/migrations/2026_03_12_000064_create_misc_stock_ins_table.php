<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('misc_stock_ins', function (Blueprint $table) {
            $table->id();
            $table->integer('legacy_doc_no')->unique();
            $table->date('doc_date')->nullable();
            $table->integer('transfer_out_no')->nullable();
            $table->date('transfer_out_date')->nullable();
            $table->string('ref_no', 20)->nullable();
            $table->date('ref_date')->nullable();
            $table->string('location', 20)->nullable();
            $table->string('branch_code', 15)->nullable();
            $table->string('branch_description', 40)->nullable();
            $table->string('branch_location', 20)->nullable();
            $table->decimal('doc_price', 13, 2)->nullable();
            $table->decimal('doc_price_vat', 13, 2)->nullable();
            $table->decimal('doc_qty', 13, 2)->nullable();
            $table->decimal('doc_cost', 13, 2)->nullable();
            $table->decimal('doc_cost_vat', 13, 2)->nullable();
            $table->tinyInteger('price_level')->nullable();
            $table->string('doc_status', 10)->nullable();
            $table->string('remarks', 100)->nullable();
            $table->string('posted_by', 15)->nullable();
            $table->timestamp('posted_at')->nullable();
            $table->string('printed_by', 15)->nullable();
            $table->timestamp('printed_at')->nullable();
            $table->string('sent_by', 15)->nullable();
            $table->timestamp('sent_at')->nullable();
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
        Schema::dropIfExists('misc_stock_ins');
    }
};
