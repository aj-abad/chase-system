<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\Schema;

/**
 * Retire debit_memos / debit_memo_items / debit_memo_details.
 *
 * These were the wrong home for legacy TDMS1/TDMS2/TDMS3 (supplier servicing —
 * a consignment sale + commission document). EtlSupplierServicing now migrates
 * that family into `servicing_orders` / `servicing_order_lines`, the canonical
 * home (docs/order-to-cash/10-supplier-servicing.md), which has its own
 * controller, routes, RBAC, and a full client module. The debit_memos tables were
 * left empty (0 rows) once TDMS1 was redirected; the controller, routes, RBAC
 * entry, ETL-reconcile coverage, and client pages are all removed in the same
 * change. "DEBIT MEMO" is a DOCTYPE value (the *sold* disposition on TDMS
 * servicing, vs 'RETURN ONLY'; also the type of the TDM return document), not a
 * third standalone document needing its own table: TDM → damage_memos
 * (return-to-supplier), TDMS → servicing_orders.
 *
 * (Unrelated: the `suppliers.debit_memo` balance column stays — a different thing.)
 *
 * Irreversible by design: the original tables accreted ~12 later migrations
 * (doc_status/pay_status FK links, index tiers, the legacy-key primary-key swap,
 * column normalizations). Reconstructing that end shape here would be fragile and
 * pointless — the servicing data re-derives from the `legacy` connection via
 * `php artisan etl:supplier-servicing` (into servicing_orders, its correct home).
 * down() is a no-op. Mirrors 2026_07_17_000001_drop_scan_van_invoices_tables.
 */
return new class extends Migration
{
    public function up(): void
    {
        // FK-safe order: children (debit_memo_id FK → debit_memos) before parent.
        Schema::dropIfExists('debit_memo_details');
        Schema::dropIfExists('debit_memo_items');
        Schema::dropIfExists('debit_memos');
    }

    public function down(): void
    {
        // No-op — see the class docblock. Re-run etl:supplier-servicing to restore
        // the servicing data (into servicing_orders, its correct home), not these
        // dropped tables.
    }
};
