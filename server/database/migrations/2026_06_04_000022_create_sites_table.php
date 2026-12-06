<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Credit-note site / branch series — sourced from cn-db `ar.site`
     * (ALCAT, MAS, SOR). Owns the running credit-note number per series;
     * `credit_notes.site_code` relates here by code.
     */
    public function up(): void
    {
        Schema::create('sites', function (Blueprint $table) {
            $table->id();
            $table->string('site_code', 20)->nullable()->unique();
            $table->integer('max_sequence_no')->nullable();
            $table->string('max_sequence_code', 40)->nullable();
            $table->integer('max_credit_no')->nullable();
            $table->string('max_credit_code', 40)->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('sites');
    }
};
