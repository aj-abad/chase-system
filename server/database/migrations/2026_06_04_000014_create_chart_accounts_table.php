<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Chart of accounts — sourced from cn-db `acc.chart`.
     * `voucher_accounts.account_code` and `journal_lines.account_code` reference
     * `account_code` here (related by code; crosswalk-free, internal to cn-db).
     */
    public function up(): void
    {
        Schema::create('chart_accounts', function (Blueprint $table) {
            $table->id();
            $table->string('account_code', 30)->unique();
            $table->string('account_description')->nullable();
            $table->string('account_title')->nullable();
            $table->string('account_type', 5)->nullable();
            $table->string('subsidized', 5)->nullable();
            $table->string('status', 5)->nullable();
            $table->decimal('debit', 15, 2)->nullable();
            $table->decimal('credit', 15, 2)->nullable();
            $table->decimal('balance', 15, 2)->nullable();
            $table->bigInteger('ledger_count')->nullable();
            $table->string('has_source', 5)->nullable();
            $table->string('is_bank', 5)->nullable();
            $table->string('expense_type')->nullable();
            $table->string('header')->nullable();
            $table->string('sub_header')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('chart_accounts');
    }
};
