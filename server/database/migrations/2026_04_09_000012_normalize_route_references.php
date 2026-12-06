<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Phase 2.7 (routes only) — Normalize route varchar columns to route_id FK.
 *
 * - customers.route_name (varchar 30, stores route name OR legacy code) → route_id FK
 * - ar_ledgers.route (varchar 15, stores route name) → route_id FK
 *
 * Matches against routes.name OR routes.legacy_code. Unmatched garbage values
 * (e.g. '0', '1' — stale legacy codes that no longer correspond to a real route)
 * are left NULL. Use etl:backfill-customer-routes to re-resolve later from
 * legacy CUSTOMER.ROUTE if needed.
 *
 * Smallint route columns on 4 other tables are all empty (dormant) — left as-is.
 * Bank normalization skipped (free-text mess on payment_remittance_items).
 */
return new class extends Migration
{
    public function up(): void
    {
        // ── Step 1: customers.route_name → route_id ─────────────────
        Schema::table('customers', function (Blueprint $blueprint) {
            $blueprint->unsignedBigInteger('route_id')->nullable();
        });

        DB::statement("
            UPDATE customers
            SET route_id = r.id
            FROM routes r
            WHERE customers.route_name IS NOT NULL
              AND TRIM(customers.route_name) != ''
              AND (
                  TRIM(customers.route_name) = r.name
                  OR TRIM(customers.route_name) = r.legacy_code
              )
        ");

        Schema::table('customers', function (Blueprint $blueprint) {
            $blueprint->foreign('route_id')->references('id')->on('routes');
            $blueprint->index('route_id');
            $blueprint->dropColumn('route_name');
        });

        // ── Step 2: ar_ledgers.route → route_id ─────────────────────
        Schema::table('ar_ledgers', function (Blueprint $blueprint) {
            $blueprint->unsignedBigInteger('route_id')->nullable();
        });

        DB::statement("
            UPDATE ar_ledgers
            SET route_id = r.id
            FROM routes r
            WHERE ar_ledgers.route IS NOT NULL
              AND TRIM(ar_ledgers.route) != ''
              AND (
                  TRIM(ar_ledgers.route) = r.name
                  OR TRIM(ar_ledgers.route) = r.legacy_code
              )
        ");

        Schema::table('ar_ledgers', function (Blueprint $blueprint) {
            $blueprint->foreign('route_id')->references('id')->on('routes');
            $blueprint->index('route_id');
            $blueprint->dropColumn('route');
        });
    }

    public function down(): void
    {
        Schema::table('ar_ledgers', function (Blueprint $blueprint) {
            $blueprint->dropForeign(['route_id']);
            $blueprint->dropIndex(['route_id']);
            $blueprint->string('route', 15)->nullable();
        });
        DB::statement("UPDATE ar_ledgers SET route = r.name FROM routes r WHERE ar_ledgers.route_id = r.id");
        Schema::table('ar_ledgers', function (Blueprint $blueprint) {
            $blueprint->dropColumn('route_id');
        });

        Schema::table('customers', function (Blueprint $blueprint) {
            $blueprint->dropForeign(['route_id']);
            $blueprint->dropIndex(['route_id']);
            $blueprint->string('route_name', 30)->nullable();
        });
        DB::statement("UPDATE customers SET route_name = r.name FROM routes r WHERE customers.route_id = r.id");
        Schema::table('customers', function (Blueprint $blueprint) {
            $blueprint->dropColumn('route_id');
        });
    }
};
