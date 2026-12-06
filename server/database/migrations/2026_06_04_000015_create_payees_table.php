<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Payee master — sourced from cn-db `acc.pay_to`.
     * Holds both registered vendors (`is_vendor='Y'`, linked `vendor_id`) and
     * ad-hoc individuals (e.g. freight-allowance payees) with no vendor record.
     */
    public function up(): void
    {
        Schema::create('payees', function (Blueprint $table) {
            $table->id();
            $table->string('name')->index();
            $table->string('is_vendor', 1)->nullable();
            $table->foreignId('vendor_id')->nullable()->constrained()->nullOnDelete();
            $table->integer('legacy_vendor_id')->nullable();
            $table->string('address')->nullable();
            $table->string('phone_1', 50)->nullable();
            $table->string('phone_2', 50)->nullable();
            $table->string('email')->nullable();
            $table->string('location')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('payees');
    }
};
