<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /** GL journal line — sourced from cn-db `acc.journal_many`. */
    public function up(): void
    {
        Schema::create('journal_lines', function (Blueprint $table) {
            $table->id();
            $table->foreignId('journal_id')->nullable()->constrained('journals')->nullOnDelete();
            $table->bigInteger('legacy_journal_no')->nullable();
            $table->string('account_code', 30)->nullable();
            $table->string('account_description')->nullable();
            $table->text('particulars')->nullable();
            $table->decimal('debit', 15, 2)->nullable();
            $table->decimal('credit', 15, 2)->nullable();
            $table->decimal('balance', 15, 2)->nullable();
            $table->bigInteger('legacy_dummy')->nullable();
            $table->date('date')->nullable();
            $table->timestamps();
            $table->index('journal_id');
            $table->index('account_code');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('journal_lines');
    }
};
