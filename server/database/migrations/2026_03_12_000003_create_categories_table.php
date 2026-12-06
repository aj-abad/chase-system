<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('categories', function (Blueprint $table) {
            $table->id();
            $table->foreignId('classification_id')->constrained();
            $table->integer('legacy_code');
            $table->string('name', 25);
            $table->foreignId('created_by')->nullable()->constrained('users');
            $table->timestamps();

            $table->unique(['classification_id', 'legacy_code']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('categories');
    }
};
