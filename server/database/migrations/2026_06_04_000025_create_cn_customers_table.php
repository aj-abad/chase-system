<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * cn-db AR customer master — sourced from `ar.customer`.
     * `credit_notes.customer_code` relates here by `legacy_code`. Standalone
     * master (parallels vendors); the crosswalk to the RMS `customers` table is
     * deferred — no FK to `customers`.
     */
    public function up(): void
    {
        Schema::create('cn_customers', function (Blueprint $table) {
            $table->id();
            $table->string('legacy_code', 30)->nullable()->index();
            $table->foreignId('cn_location_id')->nullable()->constrained('cn_locations')->nullOnDelete();
            $table->integer('legacy_location_id')->nullable();
            $table->string('customer_type', 20)->nullable();
            $table->string('name')->nullable();
            $table->string('first_name')->nullable();
            $table->string('last_name')->nullable();
            $table->string('middle_initial', 10)->nullable();
            $table->string('address')->nullable();
            $table->date('date_of_birth')->nullable();
            $table->string('place_of_birth')->nullable();
            $table->string('sex', 5)->nullable();
            $table->string('civil_status', 20)->nullable();
            $table->string('citizenship')->nullable();
            $table->string('occupation')->nullable();
            $table->string('company_name')->nullable();
            $table->string('company_address')->nullable();
            $table->string('nature_of_business')->nullable();
            $table->string('business_reg_no')->nullable();
            $table->string('reference_person')->nullable();
            $table->string('reference_phone_no')->nullable();
            $table->string('guarantor')->nullable();
            $table->string('guarantor_address')->nullable();
            $table->string('bank_reference')->nullable();
            $table->integer('terms')->nullable();
            $table->decimal('credit_limit', 15, 2)->nullable();
            $table->date('date_open')->nullable();
            $table->date('expiration_date')->nullable();
            $table->string('approved_by')->nullable();
            $table->string('remarks')->nullable();
            $table->decimal('cust_balance', 15, 2)->nullable();
            $table->decimal('pdc_balance', 15, 2)->nullable();
            $table->bigInteger('cust_ledger_num')->nullable();
            $table->bigInteger('pdc_ledger_num')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('cn_customers');
    }
};
