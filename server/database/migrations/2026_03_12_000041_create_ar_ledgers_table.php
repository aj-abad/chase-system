<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('ar_ledgers', function (Blueprint $table) {
            $table->id();
            $table->integer('legacy_doc_no')->unique();
            $table->string('doc_status', 10)->nullable();
            $table->string('collector_code', 15)->nullable();
            $table->string('collector_name', 30)->nullable();
            $table->string('route', 15)->nullable();
            $table->decimal('total_si', 13, 2)->nullable();
            $table->decimal('total_collection', 13, 2)->nullable();
            $table->integer('arp_no')->nullable();
            $table->date('arp_date')->nullable();
            $table->integer('rs_no')->nullable();
            $table->tinyInteger('rs_tag')->nullable();
            $table->string('posted_by', 15)->nullable();
            $table->timestamp('posted_at')->nullable();
            $table->string('cancelled_by', 15)->nullable();
            $table->timestamp('cancelled_at')->nullable();
            $table->string('cancelled_reason', 30)->nullable();
            $table->softDeletes();
            $table->foreignId('created_by')->nullable()->constrained('users');
            $table->foreignId('updated_by')->nullable()->constrained('users');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('ar_ledgers');
    }
};
