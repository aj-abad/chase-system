<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('van_loading_returns', function (Blueprint $table) {
            $table->id();
            $table->foreignId('van_loading_id')->constrained()->cascadeOnDelete();
            $table->string('doc_type', 4)->nullable();
            $table->string('salesman_code', 15)->nullable();
            $table->string('list_tag', 1)->nullable();
            $table->string('tag', 1)->nullable();
            $table->integer('line_number');
            $table->foreignId('item_id')->nullable()->constrained();
            $table->string('item_description', 35)->nullable();
            $table->decimal('out_qty', 13, 2)->default(0);
            $table->string('out_uom', 6)->nullable();
            $table->decimal('out_conv', 7, 2)->default(1);
            $table->decimal('out_price', 13, 2)->default(0);
            $table->decimal('out_amount', 13, 2)->default(0);
            $table->decimal('in_qty', 13, 2)->default(0);
            $table->string('in_uom', 6)->nullable();
            $table->decimal('in_conv', 7, 2)->default(1);
            $table->decimal('in_price', 13, 2)->default(0);
            $table->decimal('in_amount', 13, 2)->default(0);
            $table->decimal('credited_in_qty', 13, 2)->default(0)
                ->comment('Return qty already credited to stock; baseline for idempotent recordReturns');
            $table->decimal('gross', 13, 2)->nullable();
            $table->decimal('vat', 13, 2)->nullable();
            $table->decimal('net_cost', 13, 2)->nullable();
            $table->decimal('unit_net_cost', 13, 2)->nullable();
            $table->string('location', 20)->nullable();
            $table->string('stat', 1)->nullable();
            $table->tinyInteger('disc_code')->nullable();
            $table->decimal('disc_1', 13, 2)->nullable();
            $table->decimal('disc_2', 13, 2)->nullable();
            $table->decimal('disc_3', 13, 2)->nullable();
            $table->decimal('disc_4', 13, 2)->nullable();
            $table->decimal('disc_5', 13, 2)->nullable();
            $table->decimal('disc_amount', 13, 2)->nullable();
            $table->string('disc_tag', 10)->nullable();
            $table->string('disc_str', 20)->nullable();
            $table->timestamps();

            $table->index(['van_loading_id', 'line_number']);
            $table->index('item_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('van_loading_returns');
    }
};
