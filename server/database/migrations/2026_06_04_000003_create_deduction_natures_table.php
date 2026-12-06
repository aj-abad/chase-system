<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Voucher deduction / adjustment nature lookup — sourced from cn-db
     * `acc.nature`. Legacy ids are preserved as the primary key so the
     * deduction/adjustment FKs map across without a remap table.
     */
    public function up(): void
    {
        Schema::create('deduction_natures', function (Blueprint $table) {
            $table->integer('id')->primary();
            $table->string('code', 30)->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('deduction_natures');
    }
};
