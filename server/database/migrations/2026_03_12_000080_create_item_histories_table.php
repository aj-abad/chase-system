<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('item_histories', function (Blueprint $table) {
            $table->id();
            $table->decimal('control_no', 13, 0)->nullable();
            $table->foreignId('item_id')->nullable()->constrained();
            $table->date('transaction_date')->nullable();
            $table->integer('transaction_time')->nullable();
            $table->string('transaction_type', 10)->nullable();
            $table->string('transaction_status', 15)->nullable();
            $table->string('transaction_description', 100)->nullable();
            $table->integer('doc_no')->nullable();
            $table->date('doc_date')->nullable();
            $table->decimal('qty', 13, 2)->nullable();
            $table->string('uom', 6)->nullable();
            $table->decimal('conversion', 7, 2)->nullable();
            $table->string('sign', 1)->nullable();
            $table->decimal('begin_inventory', 13, 2)->nullable();
            $table->decimal('end_inventory', 13, 2)->nullable();
            $table->string('location_1', 20)->nullable();
            $table->string('location_2', 20)->nullable();
            $table->string('created_user', 15)->nullable();
            $table->string('posted_user', 15)->nullable();
            $table->decimal('item_cost', 13, 2)->nullable();
            $table->decimal('item_price', 13, 2)->nullable();
            $table->decimal('amount', 13, 2)->nullable();
            $table->decimal('balance', 13, 2)->nullable();
            $table->decimal('cost', 13, 2)->nullable();
            $table->string('source_type')->nullable();
            $table->unsignedBigInteger('source_id')->nullable();
            $table->unsignedBigInteger('source_line_id')->nullable();
            $table->timestamps();

            $table->index('item_id');
            $table->index('transaction_date');
            $table->index(['source_type', 'source_id'], 'item_histories_source_idx');
        });

        // App-written rows draw control_no from this sequence (legacy continued
        // the numbering). Fresh import starts at 1; ETL/runtime advance it.
        DB::statement('CREATE SEQUENCE IF NOT EXISTS item_histories_control_no_seq START WITH 1');
        DB::statement("SELECT setval('item_histories_control_no_seq', 1, false)");
    }

    public function down(): void
    {
        DB::statement('DROP SEQUENCE IF EXISTS item_histories_control_no_seq');
        Schema::dropIfExists('item_histories');
    }
};
