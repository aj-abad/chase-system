<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Accounting company lookup — sourced from cn-db `acc.company`. Prefixed
     * `acc_` to avoid collision with the RMS-sourced `companies` master.
     */
    public function up(): void
    {
        Schema::create('acc_companies', function (Blueprint $table) {
            $table->id();
            $table->integer('legacy_company_id')->nullable()->unique();
            $table->string('company_code', 20)->nullable();
            $table->string('company_name')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('acc_companies');
    }
};
