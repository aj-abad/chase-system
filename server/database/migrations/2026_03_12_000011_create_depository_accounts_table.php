<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('depository_accounts', function (Blueprint $table) {
            $table->id();
            $table->integer('legacy_code')->unique();
            $table->string('bank', 20)->nullable();
            $table->string('account_number', 30)->nullable();
            $table->string('account_name', 50)->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('depository_accounts');
    }
};
