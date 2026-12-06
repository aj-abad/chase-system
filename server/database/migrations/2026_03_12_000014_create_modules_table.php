<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('modules', function (Blueprint $table) {
            $table->id();
            $table->integer('group_number');
            $table->integer('code_number');
            $table->string('name', 50)->nullable();
            $table->timestamps();

            $table->unique(['group_number', 'code_number']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('modules');
    }
};
