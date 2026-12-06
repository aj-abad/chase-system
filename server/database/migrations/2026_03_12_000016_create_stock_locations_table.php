<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('stock_locations', function (Blueprint $table) {
            $table->id();
            $table->string('legacy_item_code', 15);
            $table->string('legacy_location', 20);
            $table->decimal('stocks', 13, 2)->nullable();
            $table->timestamps();

            $table->unique(['legacy_item_code', 'legacy_location']);
            $table->index('legacy_item_code');
            $table->index('legacy_location');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('stock_locations');
    }
};
