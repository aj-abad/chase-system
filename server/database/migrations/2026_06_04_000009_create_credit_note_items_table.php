<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Credit note lines — sourced from cn-db `ar.credit_detail`.
     */
    public function up(): void
    {
        Schema::create('credit_note_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('credit_note_id')->constrained()->cascadeOnDelete();
            $table->integer('legacy_detail_id')->nullable();
            $table->integer('sequence_no')->nullable();
            $table->date('credit_date')->nullable();
            $table->text('description')->nullable();
            $table->decimal('amount', 13, 2)->nullable();
            $table->timestamps();

            $table->index('credit_note_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('credit_note_items');
    }
};
