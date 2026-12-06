<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('vehicles', function (Blueprint $table) {
            $table->id();
            $table->string('legacy_code', 15)->unique();
            $table->string('name', 30)->nullable();
            $table->integer('t6_doc')->nullable();
            $table->string('busy', 1)->nullable();
            $table->string('tag', 1)->nullable();
            $table->decimal('capacity', 13, 2)->nullable();
            $table->decimal('load', 13, 2)->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users');
            $table->foreignId('updated_by')->nullable()->constrained('users');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('vehicles');
    }
};
