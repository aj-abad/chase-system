<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Bank lookup — sourced from cn-db `acc.bank`. Prefixed `acc_` to avoid
     * collision with the RMS-sourced `banks` master (separate system).
     */
    public function up(): void
    {
        Schema::create('acc_banks', function (Blueprint $table) {
            $table->id();
            $table->string('bank_name')->nullable()->index();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('acc_banks');
    }
};
