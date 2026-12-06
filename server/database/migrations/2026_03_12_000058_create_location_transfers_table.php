<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('location_transfers', function (Blueprint $table) {
            $table->id();
            $table->integer('legacy_doc_no')->unique();
            $table->date('doc_date')->nullable();
            $table->string('from_location', 20)->nullable();
            $table->string('to_location', 20)->nullable();
            $table->string('ref_no', 15)->nullable();
            $table->date('ref_date')->nullable();
            $table->tinyInteger('price_level')->nullable();
            $table->decimal('doc_amount', 13, 2)->nullable();
            $table->decimal('doc_vat', 13, 2)->nullable();
            $table->decimal('doc_qty', 13, 2)->nullable();
            $table->string('doc_type', 10)->nullable();
            $table->string('doc_status', 10)->nullable();
            $table->string('remarks', 100)->nullable();
            $table->string('posted_by', 15)->nullable();
            $table->timestamp('posted_at')->nullable();
            $table->string('printed_by', 15)->nullable();
            $table->timestamp('printed_at')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users');
            $table->foreignId('updated_by')->nullable()->constrained('users');
            $table->softDeletes();
            $table->string('cancelled_reason', 30)->nullable();
            $table->timestamps();

            $table->index('doc_date');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('location_transfers');
    }
};
