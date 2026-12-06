<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('dispatch_clearings', function (Blueprint $table) {
            $table->id();
            $table->integer('legacy_doc_no')->unique();
            $table->date('doc_date')->nullable();
            $table->date('delivery_date')->nullable();
            $table->string('location', 20)->nullable();
            $table->integer('wrr_doc')->nullable();
            $table->integer('rs_doc')->nullable();
            $table->integer('charge_doc')->nullable();
            $table->decimal('amount_wrr', 13, 2)->nullable();
            $table->decimal('amount_rs', 13, 2)->nullable();
            $table->decimal('amount_ar', 13, 2)->nullable();
            $table->decimal('amount_rcm', 13, 2)->nullable();
            $table->smallInteger('check_count')->nullable();
            $table->decimal('rs_check', 13, 2)->nullable();
            $table->decimal('rs_cash', 13, 2)->nullable();
            $table->decimal('amount_check', 13, 2)->nullable();
            $table->decimal('amount_cash', 13, 2)->nullable();
            $table->decimal('amount_cm', 13, 2)->nullable();
            $table->decimal('amount_cn', 13, 2)->nullable();
            $table->smallInteger('ar_count')->nullable();
            $table->smallInteger('forced_ar_count')->nullable();
            $table->smallInteger('unused_check_count')->nullable();
            $table->decimal('offset_cash', 13, 2)->nullable();
            $table->decimal('offset_check', 13, 2)->nullable();
            $table->decimal('offset_total', 13, 2)->nullable();
            $table->string('team_lead_code', 15)->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users');
            $table->foreignId('updated_by')->nullable()->constrained('users');
            $table->softDeletes();
            $table->string('cancelled_reason', 30)->nullable();
            $table->string('posted_by', 15)->nullable();
            $table->timestamp('posted_at')->nullable();
            $table->timestamps();

            $table->index('doc_date');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('dispatch_clearings');
    }
};
