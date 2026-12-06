<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('value_points', function (Blueprint $table) {
            $table->id();
            $table->integer('legacy_doc_no')->nullable()->unique();
            $table->foreignId('customer_value_card_id')->constrained();
            $table->string('type', 10); // 'earn' or 'redeem'
            $table->date('doc_date');
            $table->decimal('total_points', 13, 2)->default(0);
            $table->decimal('total_base_amount', 13, 2)->nullable();
            $table->string('reference_type', 30)->nullable();
            $table->unsignedBigInteger('reference_id')->nullable();
            $table->string('remarks', 100)->nullable();
            $table->foreignId('doc_status_id')->constrained();
            $table->timestamp('posted_at')->nullable();
            $table->timestamp('cancelled_at')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users');
            $table->foreignId('updated_by')->nullable()->constrained('users');
            $table->timestamps();
            $table->softDeletes();

            $table->index('customer_value_card_id');
            $table->index(['reference_type', 'reference_id']);
            $table->index('type');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('value_points');
    }
};
