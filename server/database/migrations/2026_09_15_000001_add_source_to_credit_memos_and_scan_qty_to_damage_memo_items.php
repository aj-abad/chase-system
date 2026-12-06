<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * A return from a customer names its document source — legacy's F2
 * "Doc.Source": the sales invoice it returns against, the pick-up authority
 * (APUS) it was collected under, or none for a return keyed in by hand.
 * All three are live practice (2025: 37% / 38% / 25% of 13,870 returns).
 * Backfilled from what the migrated rows already carry.
 *
 * damage_memo_items gains scan_qty for the return-to-supplier scan
 * (credit_memo_items already carries legacy SCANQTY).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('credit_memos', function (Blueprint $table) {
            $table->string('source', 8)->nullable()->after('si_number');
        });

        DB::statement("UPDATE credit_memos SET source = CASE
            WHEN si_number IS NOT NULL AND si_number > 0 THEN 'si'
            WHEN pickup_authority_id IS NOT NULL THEN 'apus'
            ELSE 'none' END");

        Schema::table('damage_memo_items', function (Blueprint $table) {
            $table->decimal('scan_qty', 13, 2)->default(0)->after('qty');
        });
    }

    public function down(): void
    {
        Schema::table('credit_memos', fn (Blueprint $table) => $table->dropColumn('source'));
        Schema::table('damage_memo_items', fn (Blueprint $table) => $table->dropColumn('scan_qty'));
    }
};
