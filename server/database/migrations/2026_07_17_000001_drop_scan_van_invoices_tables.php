<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\Schema;

/**
 * Retire scan_van_invoices / scan_van_invoice_items.
 *
 * These were a duplicate migration of the TSIXV1/TSIXV2/TSIXV3 van-loading
 * family — the same legacy source as van_loadings, but landing in a lossier
 * shape (TSIXV2 and TSIXV3 collapsed into one items table, discarding the
 * OUT/IN return tracking that van_loading_returns preserves). The tables had
 * no controller, routes, client usage, or reports; van_loadings is the
 * canonical home (docs/order-to-cash/11-van-loading.md) and is now wired into
 * etl:all in their place.
 *
 * Irreversible by design: the original tables accreted ~13 later migrations
 * (FK normalizations, column widenings, the delivery_status_id FK, the
 * legacy-key primary-key swap). Faithfully reconstructing that end shape here
 * would be fragile and pointless — the data re-derives from the `legacy`
 * connection via `php artisan etl:van-loadings`. down() is a no-op.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::dropIfExists('scan_van_invoice_items');
        Schema::dropIfExists('scan_van_invoices');
    }

    public function down(): void
    {
        // No-op — see the class docblock. Re-run etl:van-loadings to restore the
        // van data (into van_loadings, its correct home), not these dropped tables.
    }
};
