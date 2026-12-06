<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('damage_memo_details', function (Blueprint $table) {
            $table->id();
            $table->foreignId('damage_memo_id')->constrained()->cascadeOnDelete();
            $table->integer('line_number');
            $table->foreignId('item_id')->nullable()->constrained();
            $table->string('item_description', 35)->nullable();
            $table->decimal('qty', 13, 2)->nullable();
            $table->string('uom', 6)->nullable();
            $table->decimal('conversion', 7, 2)->nullable();
            $table->decimal('unit_cost', 13, 2)->nullable();
            $table->decimal('item_cost', 13, 2)->nullable();

            // Scan audit
            $table->string('scanned_by', 15)->nullable();
            $table->timestamp('scanned_at')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('damage_memo_details');
    }
};
