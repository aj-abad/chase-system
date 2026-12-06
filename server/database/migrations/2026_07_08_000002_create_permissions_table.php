<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('permissions', function (Blueprint $table) {
            $table->id();
            $table->string('key', 100)->unique();   // {resource}.{action}, e.g. sales-invoices.post
            $table->string('resource', 60);         // sales-invoices
            $table->string('action', 30);           // post
            $table->string('group', 30);            // Maintenance|Transaction|Accounting|System|Reports|POS
            $table->string('label', 150)->nullable();
            $table->timestamps();

            $table->index(['group', 'resource']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('permissions');
    }
};
