<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('picklist_lines', function (Blueprint $table) {
            $table->id();
            $table->foreignId('picklist_id')->constrained()->cascadeOnDelete();
            $table->foreignId('order_slip_id')->nullable()->constrained();

            $table->string('customer_code', 15)->nullable();
            $table->string('company', 50)->nullable();
            $table->smallInteger('si_type')->nullable(); // 1=MERGE, 2=PER_OS
            $table->decimal('doc_amount', 13, 2)->nullable();

            // Dimensions
            $table->decimal('volume', 11, 2)->nullable();
            $table->string('volume_uom', 3)->nullable();
            $table->decimal('weight', 11, 2)->nullable();
            $table->string('weight_uom', 3)->nullable();

            // Area / route for delivery grouping
            $table->string('area', 30)->nullable();
            $table->string('salesman_code', 20)->nullable();
            $table->string('salesman_name', 30)->nullable();

            $table->string('tag', 1)->nullable();
            $table->string('process_tag', 1)->nullable();

            $table->timestamps();

            $table->index(['picklist_id', 'order_slip_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('picklist_lines');
    }
};
