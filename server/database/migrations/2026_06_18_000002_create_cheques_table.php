<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * The cheque register: one row per received customer cheque, with a
     * clearing lifecycle (`status`: ON_HAND -> DEPOSITED -> CLEARED | BOUNCED)
     * that is independent of the document workflow (`doc_status_id`:
     * OPEN -> POSTED | CANCELLED). See docs/CHEQUES_MODULE_PLAN.md.
     *
     * `ar_payment_item_id` links a migrated cheque back to the AR line it came
     * from (null = entered new in this module). That FK also gates validation:
     * new/manual cheques get stricter rules than thin migrated history.
     */
    public function up(): void
    {
        Schema::create('cheques', function (Blueprint $table) {
            $table->id();

            // Provenance / parent-AR link (set by ETL; null for new entries).
            $table->foreignId('ar_payment_item_id')->nullable()->constrained('ar_payment_items')->nullOnDelete();
            $table->integer('legacy_doc_no')->nullable();

            // Identity & party.
            $table->string('cheque_no', 25)->nullable();
            $table->foreignId('customer_id')->nullable()->constrained('customers');
            $table->string('bank', 50)->nullable();             // banks.name value (string, matches cashier_switchings convention)

            // Dates.
            $table->date('cheque_date')->nullable();            // drawn date
            $table->date('maturity_date')->nullable();          // PDC clearing-eligible date
            $table->date('received_date')->nullable();          // when the cheque was taken in

            // Money.
            $table->decimal('amount', 13, 2)->default(0);       // cheque face value
            $table->decimal('applied_amount', 13, 2)->default(0); // sum of application lines (denormalized)

            // Classification & clearing lifecycle.
            $table->string('cheque_type', 10)->nullable();      // CURRENT | POSTDATED
            $table->string('status', 12)->nullable();           // ON_HAND | DEPOSITED | CLEARED | BOUNCED (set at post)
            $table->boolean('ar_applied')->default(false);

            // Deposit / clear / bounce (populated in P2).
            $table->string('depository_account', 50)->nullable();
            $table->date('deposited_date')->nullable();
            $table->date('cleared_date')->nullable();
            $table->date('bounced_date')->nullable();
            $table->string('bounce_reason', 50)->nullable();
            $table->unsignedBigInteger('replacement_cheque_id')->nullable();

            // Document workflow + audit lifecycle.
            $table->string('remarks', 100)->nullable();
            $table->string('cancelled_reason', 30)->nullable();
            $table->foreignId('doc_status_id')->nullable()->constrained('doc_statuses');
            $table->foreignId('created_by')->nullable()->constrained('users');
            $table->foreignId('updated_by')->nullable()->constrained('users');
            $table->foreignId('posted_by_id')->nullable()->constrained('users');
            $table->timestamp('posted_at')->nullable();
            $table->timestamps();
            $table->softDeletes();

            $table->index('doc_status_id');
            $table->index('customer_id');
            $table->index('cheque_no');
            $table->index('status');
            $table->index('maturity_date');
        });

        // Self-referencing FK added after the table exists (bounced cheque -> its replacement).
        Schema::table('cheques', function (Blueprint $table) {
            $table->foreign('replacement_cheque_id')->references('id')->on('cheques')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('cheques');
    }
};
