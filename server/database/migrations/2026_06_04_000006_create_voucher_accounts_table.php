<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Voucher account / journal lines — sourced from cn-db `acc.vouch_account`.
     */
    public function up(): void
    {
        Schema::create('voucher_accounts', function (Blueprint $table) {
            $table->id();
            $table->foreignId('voucher_id')->constrained()->cascadeOnDelete();
            $table->integer('legacy_entry_id')->nullable();
            $table->string('account_code', 30)->nullable();
            $table->date('trans_date')->nullable();
            $table->date('entry_date')->nullable();
            $table->string('entry_ref', 20)->nullable();
            $table->text('particulars')->nullable();
            $table->decimal('debit', 13, 2)->nullable();
            $table->decimal('credit', 13, 2)->nullable();
            $table->text('remarks')->nullable();
            $table->timestamps();

            $table->index('voucher_id');
            $table->index('account_code');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('voucher_accounts');
    }
};
