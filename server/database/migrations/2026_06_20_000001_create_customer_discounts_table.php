<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('customer_discounts', function (Blueprint $table) {
            $table->id();
            $table->foreignId('customer_id')->constrained()->cascadeOnDelete();
            $table->foreignId('supplier_id')->nullable()->constrained();
            $table->string('supplier_name', 50)->nullable();
            $table->decimal('discount_1', 8, 2)->nullable();
            $table->decimal('discount_2', 8, 2)->nullable();
            $table->decimal('discount_3', 8, 2)->nullable();
            $table->decimal('discount_4', 8, 2)->nullable();
            $table->decimal('discount_5', 8, 2)->nullable();
            // DISCA — additional discount percent (legacy stores some rows' only
            // rate here, e.g. DISC1..5=0 / DISCA=3.57). Folded into the cascade.
            $table->decimal('discount_additional', 8, 2)->nullable();
            // DISCAMT — stored total peso amount (mostly 0); kept for reporting only.
            $table->decimal('discount_amount', 13, 2)->nullable();
            $table->string('discount_tag', 10)->nullable();
            $table->string('funding_source', 20)->nullable();   // DISCSTR: SUPPLIER | INHOUSE
            $table->smallInteger('legacy_disc_code')->nullable(); // DISCCODE
            $table->smallInteger('promo_tag')->nullable();        // PROMOTAG flag
            $table->date('start_date')->nullable();
            $table->date('end_date')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users');
            $table->foreignId('updated_by')->nullable()->constrained('users');
            $table->timestamps();

            $table->unique(['customer_id', 'supplier_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('customer_discounts');
    }
};
