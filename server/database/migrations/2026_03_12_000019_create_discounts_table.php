<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('discounts', function (Blueprint $table) {
            $table->id();
            $table->string('legacy_code', 2)->unique();
            $table->string('name', 20)->nullable();
            $table->decimal('amount', 13, 2)->nullable();
            $table->decimal('max_amount', 13, 2)->nullable();
            $table->decimal('max_sales', 13, 2)->nullable();
            $table->boolean('before_amount')->nullable();
            $table->boolean('before_vat')->nullable();
            $table->string('type', 1)->nullable();
            $table->tinyInteger('item_type')->nullable();
            $table->boolean('taxable')->nullable();
            $table->string('tag', 20)->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('discounts');
    }
};
