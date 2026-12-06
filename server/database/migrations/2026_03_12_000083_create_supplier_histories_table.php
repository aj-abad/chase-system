<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('supplier_histories', function (Blueprint $table) {
            $table->id();
            $table->integer('control_no')->nullable();
            $table->foreignId('supplier_id')->nullable()->constrained();
            $table->date('transaction_date')->nullable();
            $table->string('action', 10)->nullable();
            $table->string('type', 10)->nullable();
            $table->string('transaction_type', 10)->nullable();
            $table->integer('doc_no')->nullable();
            $table->string('ref_no', 10)->nullable();
            $table->date('ref_date')->nullable();
            $table->string('description', 60)->nullable();
            $table->decimal('amount', 13, 2)->nullable();
            $table->decimal('amount_2', 13, 2)->nullable();
            $table->decimal('balance', 13, 2)->nullable();
            $table->string('doc_ref_no', 20)->nullable();
            $table->date('doc_ref_date')->nullable();
            $table->string('posted_user', 15)->nullable();
            $table->timestamp('posted_at')->nullable();
            $table->integer('rec_no')->nullable();
            $table->timestamps();

            $table->index('supplier_id');
            $table->index('transaction_date');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('supplier_histories');
    }
};
