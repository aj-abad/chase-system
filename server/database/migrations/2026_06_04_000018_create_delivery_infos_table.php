<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /** Per-delivery invoice info — sourced from cn-db `acc.delivery_info`. */
    public function up(): void
    {
        Schema::create('delivery_infos', function (Blueprint $table) {
            $table->id();
            $table->integer('legacy_info_id')->nullable()->unique();
            $table->foreignId('delivery_entry_id')->nullable()->constrained()->nullOnDelete();
            $table->integer('legacy_entry_id')->nullable();
            $table->foreignId('vendor_id')->nullable()->constrained()->nullOnDelete();
            $table->integer('legacy_vendor_id')->nullable();
            $table->foreignId('company_id')->nullable()->constrained('acc_companies')->nullOnDelete();
            $table->integer('legacy_company_id')->nullable();
            $table->string('invoice_no')->nullable();
            $table->string('term_code', 30)->nullable();
            $table->string('is_paid', 1)->nullable();
            $table->string('is_prepaid', 1)->nullable();
            $table->date('date_paid')->nullable();
            $table->date('invoice_date')->nullable();
            $table->date('due_date')->nullable();
            $table->decimal('amount', 15, 2)->nullable();
            $table->timestamps();
            $table->index('delivery_entry_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('delivery_infos');
    }
};
