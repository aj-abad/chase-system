<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Voucher deduction lines — sourced from cn-db `acc.vouch_deduct`.
     * "Return upon delivery" (RUD) lives in `remarks` (free text, nature CM).
     */
    public function up(): void
    {
        Schema::create('voucher_deductions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('voucher_id')->constrained()->cascadeOnDelete();
            $table->integer('legacy_entry_id')->nullable();
            $table->foreignId('nature_id')->nullable()->constrained('deduction_natures')->nullOnDelete();
            $table->date('trans_date')->nullable();
            $table->date('entry_date')->nullable();
            $table->string('entry_ref', 20)->nullable();
            $table->text('remarks')->nullable();
            $table->decimal('amount', 13, 2)->nullable();
            $table->timestamps();

            $table->index('voucher_id');
            $table->index('nature_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('voucher_deductions');
    }
};
