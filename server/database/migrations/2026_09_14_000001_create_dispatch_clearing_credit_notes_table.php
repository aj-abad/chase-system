<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * A credit note applied to an invoice on a dispatch clearing (legacy TDO
 * "Assign CN", TCM019 ValidateCN). The clearing line's cn_amount had been a
 * free number with nothing behind it; this is what is behind it, and what
 * the credit note's remaining balance is counted from.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('dispatch_clearing_credit_notes', function (Blueprint $table) {
            $table->id();
            $table->foreignId('dispatch_clearing_item_id')->constrained()->cascadeOnDelete();
            $table->foreignId('credit_note_id')->constrained();
            $table->decimal('amount', 13, 2);
            $table->foreignId('created_by')->nullable()->constrained('users');
            $table->timestamps();

            $table->unique(['dispatch_clearing_item_id', 'credit_note_id'], 'dc_credit_notes_line_cn_unique');
            $table->index('credit_note_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('dispatch_clearing_credit_notes');
    }
};
