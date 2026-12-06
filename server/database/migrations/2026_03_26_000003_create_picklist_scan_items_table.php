<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('picklist_scan_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('picklist_id')->constrained()->cascadeOnDelete();
            $table->foreignId('item_id')->nullable()->constrained();

            $table->string('item_description', 35)->nullable();
            $table->decimal('ordered_qty', 13, 2)->default(0);
            $table->decimal('scanned_qty', 13, 2)->default(0);
            $table->string('uom', 6)->nullable();
            $table->decimal('conversion', 7, 2)->nullable();
            $table->string('location', 20)->nullable();

            // Pricing snapshot
            $table->decimal('price', 13, 2)->nullable();
            $table->decimal('amount', 13, 2)->nullable();

            // Discount snapshot
            $table->smallInteger('discount_code')->nullable();
            $table->decimal('discount_1', 13, 2)->nullable();
            $table->decimal('discount_2', 13, 2)->nullable();
            $table->decimal('discount_3', 13, 2)->nullable();
            $table->decimal('discount_4', 13, 2)->nullable();
            $table->decimal('discount_5', 13, 2)->nullable();
            $table->decimal('discount_additional', 13, 2)->nullable();

            $table->string('salesman_code', 15)->nullable();
            $table->integer('sort_order')->nullable();
            $table->string('tag', 1)->nullable();
            $table->string('process_tag', 1)->nullable();

            $table->timestamps();

            $table->index('picklist_id');
            $table->index('item_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('picklist_scan_items');
    }
};
