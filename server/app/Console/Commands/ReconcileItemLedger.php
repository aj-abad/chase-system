<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

/**
 * Phase 1E — reconcile the item ledger against item master stock.
 *
 * For every item that has ledger history, compares the most recent
 * item_histories.end_inventory to the item's current physical on-hand
 * (stock_stockroom + stock_selling_area + stock_bad_order) and reports drift.
 *
 * App-written rows (source_id set) always reconcile by construction —
 * ItemHistoryWriter sets end_inventory = on-hand after each post. So drift
 * surfaced here is the migrated ETL baseline (legacy ITMHIST vs migrated stock)
 * unless --app-only is passed, which narrows to ledger rows the app produced.
 */
class ReconcileItemLedger extends Command
{
    protected $signature = 'inventory:reconcile-ledger
        {--tolerance=0.01 : Absolute qty difference still considered a match}
        {--limit=50 : Number of worst mismatches to list}
        {--app-only : Only check items that have at least one app-written (source_id) ledger row}';

    protected $description = 'Reconcile each item ledger (latest end_inventory) against current on-hand and report drift.';

    public function handle(): int
    {
        $tolerance = (float) $this->option('tolerance');
        $limit = (int) $this->option('limit');
        $appOnly = (bool) $this->option('app-only');

        $appFilter = $appOnly
            ? 'AND EXISTS (SELECT 1 FROM item_histories a WHERE a.item_id = i.id AND a.source_id IS NOT NULL)'
            : '';

        // One row per item that has history: current on-hand + latest ledger balance.
        $inner = "
            SELECT
              i.id,
              (COALESCE(i.stock_stockroom,0) + COALESCE(i.stock_selling_area,0) + COALESCE(i.stock_bad_order,0)) AS onhand,
              COALESCE(h.end_inventory, 0) AS ledger,
              ABS((COALESCE(i.stock_stockroom,0) + COALESCE(i.stock_selling_area,0) + COALESCE(i.stock_bad_order,0)) - COALESCE(h.end_inventory,0)) AS diff
            FROM items i
            JOIN LATERAL (
              SELECT end_inventory FROM item_histories ih
              WHERE ih.item_id = i.id
              ORDER BY ih.control_no DESC NULLS LAST, ih.id DESC
              LIMIT 1
            ) h ON TRUE
            WHERE EXISTS (SELECT 1 FROM item_histories x WHERE x.item_id = i.id) {$appFilter}
        ";

        $this->info('Reconciling item ledger vs on-hand'.($appOnly ? ' (app-written only)' : '').'…');

        $summary = DB::selectOne("
            SELECT
              COUNT(*) AS total,
              COUNT(*) FILTER (WHERE diff <= ?) AS matched,
              COUNT(*) FILTER (WHERE diff > ?) AS mismatched
            FROM ({$inner}) t
        ", [$tolerance, $tolerance]);

        $total = (int) $summary->total;
        $matched = (int) $summary->matched;
        $mismatched = (int) $summary->mismatched;

        if ($total === 0) {
            $this->warn('No items with ledger history'.($appOnly ? ' from app posts' : '').'.');

            return self::SUCCESS;
        }

        $pct = round($matched * 100 / $total, 1);
        $this->line("  items checked : {$total}");
        $this->line("  reconciled    : {$matched} ({$pct}%)");
        $this->line("  drifted       : {$mismatched}");

        if ($mismatched > 0) {
            $rows = DB::select("
                SELECT id, onhand, ledger, diff
                FROM ({$inner}) t
                WHERE diff > ?
                ORDER BY diff DESC
                LIMIT ?
            ", [$tolerance, $limit]);

            $this->newLine();
            $this->warn("Top {$mismatched} drift items (showing up to {$limit}):");
            $this->table(
                ['item_id', 'on_hand', 'ledger_end', 'diff'],
                array_map(fn ($r) => [$r->id, $r->onhand, $r->ledger, $r->diff], $rows),
            );
        }

        // Non-zero exit when app-written rows drift — that would be a real bug.
        return ($appOnly && $mismatched > 0) ? self::FAILURE : self::SUCCESS;
    }
}
