<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('cost_histories', function (Blueprint $table) {
            $table->id();
            $table->foreignId('item_id')->nullable()->constrained();
            $table->decimal('supplier_cost', 13, 2)->nullable();
            $table->decimal('disc_1', 7, 2)->nullable();
            $table->decimal('disc_2', 7, 2)->nullable();
            $table->decimal('disc_3', 7, 2)->nullable();
            $table->decimal('disc_4', 7, 2)->nullable();
            $table->decimal('disc_5', 7, 2)->nullable();
            $table->decimal('disc_amount', 13, 2)->nullable();
            $table->decimal('add_1', 7, 2)->nullable();
            $table->decimal('add_2', 7, 2)->nullable();
            $table->decimal('add_3', 7, 2)->nullable();
            $table->decimal('add_4', 7, 2)->nullable();
            $table->decimal('add_5', 7, 2)->nullable();
            $table->decimal('add_amount', 13, 2)->nullable();
            $table->decimal('cost_add', 13, 2)->nullable();
            $table->decimal('cost_disc', 13, 2)->nullable();
            $table->tinyInteger('vat_type')->nullable();
            $table->decimal('vatable', 13, 2)->nullable();
            $table->decimal('vat', 13, 2)->nullable();
            $table->decimal('cost_net', 13, 2)->nullable();
            $table->decimal('unit_cost_net', 13, 2)->nullable();
            $table->decimal('sel_price_1', 13, 2)->nullable();
            $table->decimal('sel_price_2', 13, 2)->nullable();
            $table->decimal('sel_price_3', 13, 2)->nullable();
            $table->decimal('sel_price_4', 13, 2)->nullable();
            $table->decimal('sel_price_5', 13, 2)->nullable();
            $table->decimal('sel_price_6', 13, 2)->nullable();
            $table->decimal('sel_price_7', 13, 2)->nullable();
            $table->decimal('sel_price_8', 13, 2)->nullable();
            $table->decimal('sel_price_9', 13, 2)->nullable();
            $table->decimal('sel_price_10', 13, 2)->nullable();
            $table->decimal('markup_1', 7, 2)->nullable();
            $table->decimal('markup_2', 7, 2)->nullable();
            $table->decimal('markup_3', 7, 2)->nullable();
            $table->decimal('markup_4', 7, 2)->nullable();
            $table->decimal('markup_5', 7, 2)->nullable();
            $table->decimal('markup_6', 7, 2)->nullable();
            $table->decimal('markup_7', 7, 2)->nullable();
            $table->decimal('markup_8', 7, 2)->nullable();
            $table->decimal('markup_9', 7, 2)->nullable();
            $table->decimal('markup_10', 7, 2)->nullable();
            $table->date('change_date')->nullable();
            $table->decimal('old_cost', 13, 2)->nullable();
            $table->decimal('new_cost', 13, 2)->nullable();
            $table->string('module', 20)->nullable();
            $table->string('updated_user', 20)->nullable();
            $table->timestamp('legacy_updated_at')->nullable();
            $table->integer('rec_no')->nullable();
            $table->timestamps();

            $table->index('item_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('cost_histories');
    }
};
