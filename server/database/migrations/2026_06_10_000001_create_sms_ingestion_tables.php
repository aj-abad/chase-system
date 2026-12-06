<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * SMS order-ingestion foundation (legacy PCTRL/PCTRLX rebuild).
 *
 * - salesman_phones: the CPNO→salesman registry the legacy schema never had
 *   (its absence caused the historical INVALID SALESMAN rejections).
 * - sms_messages: staging ledger merging legacy SMSLIST (received log) and
 *   SMSLISTU (error queue + OSDOC link) into one table with a status enum.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('salesman_phones', function (Blueprint $table) {
            $table->id();
            $table->foreignId('salesman_id')->constrained('salesmen')->cascadeOnDelete();
            $table->string('phone', 20)->unique();
            $table->string('label', 40)->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();

            $table->index('salesman_id');
        });

        Schema::create('sms_messages', function (Blueprint $table) {
            $table->id();
            $table->string('source', 30);            // adapter that produced it, e.g. 'sqlite-mock'
            $table->string('external_id', 64);       // phone sms row id (Android sms._id)
            $table->string('sender_phone', 20);
            $table->text('body');
            $table->timestamp('sent_at')->nullable();
            $table->timestamp('received_at');
            $table->string('dedup_hash', 40);

            // Lifecycle: PENDING → PARSED → POSTED, or a terminal error bucket.
            $table->string('status', 24)->default('PENDING');
            $table->string('error_reason', 40)->nullable();

            // Parsed / resolved references (filled as the row advances).
            $table->string('trx_type', 4)->nullable();
            $table->foreignId('salesman_id')->nullable()->constrained('salesmen')->nullOnDelete();
            $table->foreignId('customer_id')->nullable()->constrained('customers')->nullOnDelete();
            $table->foreignId('order_slip_id')->nullable()->constrained('order_slips')->nullOnDelete();
            $table->timestamp('processed_at')->nullable();
            $table->timestamps();

            $table->unique(['source', 'external_id']);
            $table->index('dedup_hash');
            $table->index('status');
            $table->index('salesman_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('sms_messages');
        Schema::dropIfExists('salesman_phones');
    }
};
