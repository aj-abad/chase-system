<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('cashier_deposits', function (Blueprint $table) {
            $table->id();
            $table->integer('legacy_doc_no')->nullable();
            $table->date('deposit_date')->nullable();
            $table->string('deposit_type', 10)->nullable();
            $table->string('deposit_account', 20)->nullable();
            $table->string('deposit_reference', 20)->nullable();
            $table->decimal('amount', 13, 2)->nullable();
            $table->string('doc_status', 10)->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users');
            $table->foreignId('updated_by')->nullable()->constrained('users');
            $table->string('posted_by', 15)->nullable();
            $table->timestamp('posted_at')->nullable();
            $table->string('printed_by', 15)->nullable();
            $table->timestamp('printed_at')->nullable();
            $table->softDeletes();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('cashier_deposits');
    }
};
