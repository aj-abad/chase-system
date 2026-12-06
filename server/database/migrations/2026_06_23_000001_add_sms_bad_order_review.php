<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * AB bad-order SMS review queue. AB messages resolve their salesman/customer/
 * items like a sales order but build no document (a salesman-reported customer
 * bad-order has no clean home — DamageMemo is supplier-facing, CreditMemo is
 * SI-scoped). Instead they land in a review queue: the parsed lines persist to
 * sms_bad_order_items and an operator resolves/dismisses each message.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('sms_messages', function (Blueprint $table) {
            // Review lifecycle for AB (status=UNROUTED) rows. NULL = pending review.
            $table->string('resolution', 12)->nullable();        // RESOLVED | DISMISSED
            $table->string('resolution_note', 200)->nullable();
            $table->timestamp('resolved_at')->nullable();
            $table->foreignId('resolved_by')->nullable()->constrained('users');
        });

        Schema::create('sms_bad_order_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('sms_message_id')->constrained()->cascadeOnDelete();
            $table->unsignedSmallInteger('line_number');
            $table->foreignId('item_id')->nullable()->constrained();
            $table->string('item_code', 30);
            $table->decimal('qty', 13, 2);
            $table->string('uom', 6);
            $table->unsignedSmallInteger('reason_code')->nullable();   // legacy BOTYPE 1-15
            $table->timestamps();

            $table->index('sms_message_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('sms_bad_order_items');

        Schema::table('sms_messages', function (Blueprint $table) {
            $table->dropConstrainedForeignId('resolved_by');
            $table->dropColumn(['resolution', 'resolution_note', 'resolved_at']);
        });
    }
};
