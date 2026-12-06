<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Accounts-payable vendor master — sourced from cn-db `acc.vendor`.
     * Distinct from the RMS-sourced `suppliers`; crosswalk deferred.
     */
    public function up(): void
    {
        Schema::create('vendors', function (Blueprint $table) {
            $table->id();
            $table->integer('legacy_vendor_id')->nullable()->unique();
            $table->string('vendor_code', 20)->nullable();
            $table->string('name')->nullable();
            $table->string('contact_person')->nullable();
            $table->string('address')->nullable();
            $table->string('phone', 50)->nullable();
            $table->string('fax', 50)->nullable();
            $table->string('email')->nullable();
            $table->string('url')->nullable();
            $table->string('tin_no', 30)->nullable();
            $table->string('term_code', 10)->nullable();
            $table->string('alt_name')->nullable();
            $table->string('remarks')->nullable();
            // Self-service AP crosswalk: a vendor (AP payee) maps to its RMS
            // supplier (item-supply side). Nullable — populated by the vendor-link
            // mapping UI / auto-link, not the ETL. Enables supplier-side AP views.
            $table->foreignId('supplier_id')->nullable()->constrained()->nullOnDelete();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('vendors');
    }
};
