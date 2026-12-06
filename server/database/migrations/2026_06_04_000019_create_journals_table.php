<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /** GL journal header — sourced from cn-db `acc.journal`. */
    public function up(): void
    {
        Schema::create('journals', function (Blueprint $table) {
            $table->id();
            $table->bigInteger('legacy_journal_no')->nullable()->unique();
            $table->date('date')->nullable();
            $table->time('time')->nullable();
            $table->string('posted_by')->nullable();
            $table->text('particulars')->nullable();
            $table->string('transaction_type', 30)->nullable();
            $table->foreignId('voucher_id')->nullable()->constrained('vouchers')->nullOnDelete();
            $table->string('source', 20)->nullable();
            $table->timestamps();

            $table->index('voucher_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('journals');
    }
};
