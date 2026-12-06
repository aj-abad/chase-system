<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * AP deduction-name lookup — sourced from cn-db `acc.deduction`.
     * Distinct from `deduction_natures` (acc.nature); this is a separate
     * free-name list used on the AP side.
     */
    public function up(): void
    {
        Schema::create('ap_deductions', function (Blueprint $table) {
            $table->id();
            $table->string('name')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('ap_deductions');
    }
};
