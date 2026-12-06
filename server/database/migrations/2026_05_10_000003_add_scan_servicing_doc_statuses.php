<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Seed the two new doc_statuses needed by the supplier-servicing module.
     *
     *   SCAN_STAGED — scan-source row freshly imported from TSIX1.TSIXTYPE='B'.
     *                 Awaiting /complete (customer + prices + service charge).
     *                 display_order=5 places it before OPEN(10) so workflow
     *                 sort puts staging rows first.
     *
     *   COMPLETING  — transient state during the /complete request lifecycle
     *                 (between submit and validation pass). Most rows will
     *                 not observably sit in this state, but we reserve a
     *                 status row so audit logs can record the transition.
     *                 display_order=8 between SCAN_STAGED(5) and OPEN(10).
     *
     * Both statuses are additive — no existing rows reference them. Safe to
     * roll back: down() simply deletes if no FK references exist.
     */
    public function up(): void
    {
        $now = now();
        DB::table('doc_statuses')->insert([
            ['name' => 'SCAN_STAGED', 'display_order' => 5,  'created_at' => $now, 'updated_at' => $now],
            ['name' => 'COMPLETING',  'display_order' => 8,  'created_at' => $now, 'updated_at' => $now],
        ]);
    }

    public function down(): void
    {
        DB::table('doc_statuses')
            ->whereIn('name', ['SCAN_STAGED', 'COMPLETING'])
            ->delete();
    }
};
