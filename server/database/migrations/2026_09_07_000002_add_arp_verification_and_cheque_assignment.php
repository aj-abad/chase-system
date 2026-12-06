<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Two halves of legacy ARP that the port had flattened away.
 *
 * **Verification.** ARP had a Verify Payment step (ARP001 / VERIFYMULTI)
 * between capture and posting: the collector enters the collection, a second
 * person checks the cheques and amounts against the physical batch, and only a
 * verified payment can post. It is its own pair of columns rather than a
 * doc_status because ar_payments derives `status` from posted/cancelled
 * markers, and because a verification is a fact about *who* checked it, which
 * a status cannot carry.
 *
 * **Cheque assignment.** `cheque_applications` already models the cheque↔SI
 * many-to-many (legacy ARPCHK). What it could not say is which collection line
 * an assignment was made on, so two payments settling the same invoice were
 * indistinguishable. That is what `ar_payment_item_id` records.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('ar_payments', function (Blueprint $table) {
            $table->timestamp('verified_at')->nullable();
            $table->foreignId('verified_by_id')->nullable()->constrained('users');
        });

        Schema::table('cheque_applications', function (Blueprint $table) {
            $table->foreignId('ar_payment_item_id')->nullable()->constrained('ar_payment_items')->cascadeOnDelete();
            $table->index('ar_payment_item_id');
        });
    }

    public function down(): void
    {
        Schema::table('cheque_applications', function (Blueprint $table) {
            $table->dropConstrainedForeignId('ar_payment_item_id');
        });

        Schema::table('ar_payments', function (Blueprint $table) {
            $table->dropConstrainedForeignId('verified_by_id');
            $table->dropColumn('verified_at');
        });
    }
};
