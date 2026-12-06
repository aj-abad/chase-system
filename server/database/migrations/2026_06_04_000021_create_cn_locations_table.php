<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /** cn-db AR location lookup — sourced from `ar.location`. */
    public function up(): void
    {
        Schema::create('cn_locations', function (Blueprint $table) {
            $table->id();
            $table->integer('legacy_location_id')->nullable()->unique();
            $table->string('name')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('cn_locations');
    }
};
