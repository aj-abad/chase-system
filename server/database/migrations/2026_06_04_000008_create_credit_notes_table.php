<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Credit note header (cn-db accounting) — sourced from `ar.credit_note`.
     *
     * Created after the TCN1 `credit_notes` table is renamed to
     * `return_credit_notes`, so this canonical table reuses the `credit_notes`
     * name for the high-volume cn-db system. Customer is linked by legacy code
     * string (`customer_code`); the FK to `customers` is deferred until the
     * cn-db ↔ RMS customer crosswalk is built.
     */
    public function up(): void
    {
        Schema::create('credit_notes', function (Blueprint $table) {
            $table->id();
            $table->foreignId('doc_status_id')->nullable()->constrained('doc_statuses')->nullOnDelete();
            $table->foreignId('pay_status_id')->nullable()->constrained('pay_statuses')->nullOnDelete();
            // Legacy ar.credit_note.credit_note_id — unique PK, used to remap line FKs.
            $table->integer('legacy_cn_id')->nullable()->unique();
            // credit_note_no (e.g. SOR-005204) — series number; indexed, not unique
            // (cn-db data quality across series is unverified).
            $table->string('legacy_doc_no', 40)->nullable();
            $table->date('credit_date')->nullable();
            $table->date('doc_date')->nullable();

            // Customer link deferred — legacy code kept, FK column unconstrained.
            $table->string('customer_code', 20)->nullable();
            $table->unsignedBigInteger('customer_id')->nullable();

            $table->decimal('total_amount', 13, 2)->nullable();
            $table->string('site_code', 20)->nullable();
            $table->string('principal_code', 20)->nullable();
            $table->string('program_code', 20)->nullable();
            $table->string('prepared_by')->nullable();
            $table->string('title_1')->nullable();
            $table->string('title_2')->nullable();
            $table->string('title_3')->nullable();
            $table->string('title_4')->nullable();
            $table->smallInteger('printed_copy')->nullable();
            $table->string('is_draft', 3)->nullable();
            $table->integer('legacy_lookup_id')->nullable();

            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('updated_by')->nullable()->constrained('users')->nullOnDelete();
            $table->softDeletes();
            $table->timestamps();

            $table->index('doc_status_id');
            $table->index('customer_code');
            $table->index('legacy_doc_no');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('credit_notes');
    }
};
