<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * CLOSED — a posted purchase order the buyer has finished with, whether it was
 * fully received or the outstanding balance was abandoned (legacy TPO's
 * "Close P.O.", `?UNPOST:2`).
 *
 * It sits at 75, between POSTED(70) and CLEARED(80), so workflow ordering puts
 * a closed PO after a live one but before the settlement statuses. The PO's old
 * `delivery_status` string column is not reused: that axis was folded into
 * doc_status on 2026-07-17 and nothing reads it any more.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (DB::table('doc_statuses')->where('name', 'CLOSED')->exists()) {
            return;
        }

        $now = now();
        DB::table('doc_statuses')->insert([
            ['name' => 'CLOSED', 'display_order' => 75, 'created_at' => $now, 'updated_at' => $now],
        ]);
    }

    public function down(): void
    {
        DB::table('doc_statuses')->where('name', 'CLOSED')->delete();
    }
};
