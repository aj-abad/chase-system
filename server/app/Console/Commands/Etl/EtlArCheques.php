<?php

namespace App\Console\Commands\Etl;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

/**
 * Build the cheque register from already-migrated AR payment lines.
 *
 * Source: every `ar_payment_items` row with `check_amount > 0` (≈49,548). This
 * is Postgres→Postgres (no legacy MSSQL crawl) — see CHEQUES_MODULE_PLAN §7.
 *
 * Critically it writes the cheque + its application + the parent-AR FK and
 * NOTHING else: the payment is ALREADY on `sales_invoices` (via the original
 * ar_payment flow), so re-posting it here would double-count. Migrated cheques
 * therefore land status=CLEARED with `ar_applied = false` — bouncing one will
 * not touch AR (that reversal belongs to AR-payment unpost).
 *
 * Fidelity (accepted): cheque numbers survive only where `check_no` was set
 * (~104 rows); no bank/maturity/deposit dates; one cheque per line. Idempotent.
 */
class EtlArCheques extends Command
{
    protected $signature = 'etl:ar-cheques {--fresh : Delete previously-migrated cheques first (keeps manual entries)}';

    protected $description = 'Migrate cheque-bearing ar_payment_items into the cheque register (CLEARED, AR-linked, no AR mutation).';

    public function handle(): int
    {
        if ($this->option('fresh')) {
            // Only migrated rows (ar_payment_item_id IS NOT NULL) — never touch
            // manually-entered cheques.
            DB::statement(<<<'SQL'
                DELETE FROM cheque_applications ca
                USING cheques c
                WHERE ca.cheque_id = c.id AND c.ar_payment_item_id IS NOT NULL
            SQL);
            $deleted = DB::table('cheques')->whereNotNull('ar_payment_item_id')->delete();
            $this->info("Fresh: removed {$deleted} previously-migrated cheques.");
        }

        $this->info('Importing cheques from ar_payment_items (check_amount > 0)...');

        $cheques = DB::affectingStatement(<<<'SQL'
            INSERT INTO cheques (
                ar_payment_item_id, legacy_doc_no, cheque_no, customer_id,
                amount, applied_amount, cheque_type, status, ar_applied,
                received_date, cleared_date, doc_status_id, created_at, updated_at
            )
            SELECT
                api.id,
                ap.id,
                NULLIF(TRIM(api.check_no), ''),
                COALESCE(si.customer_id, cust.id),
                api.check_amount,
                api.check_amount,
                'CURRENT',
                'CLEARED',
                false,
                ap.doc_date,
                ap.doc_date,
                (SELECT id FROM doc_statuses WHERE name = 'POSTED' LIMIT 1),
                now(),
                now()
            FROM ar_payment_items api
            LEFT JOIN ar_payments ap ON ap.id = api.ar_payment_id
            LEFT JOIN sales_invoices si ON si.id = api.sales_invoice_id
            LEFT JOIN customers cust ON cust.code = api.customer_code
            WHERE api.check_amount > 0
              AND NOT EXISTS (SELECT 1 FROM cheques c WHERE c.ar_payment_item_id = api.id)
        SQL);

        $this->info("Inserted {$cheques} cheques.");

        $apps = DB::affectingStatement(<<<'SQL'
            INSERT INTO cheque_applications (cheque_id, sales_invoice_id, si_number, amount, created_at, updated_at)
            SELECT c.id, api.sales_invoice_id, NULLIF(TRIM(api.si_number), ''), api.check_amount, now(), now()
            FROM cheques c
            JOIN ar_payment_items api ON api.id = c.ar_payment_item_id
            WHERE NOT EXISTS (SELECT 1 FROM cheque_applications ca WHERE ca.cheque_id = c.id)
        SQL);

        $this->info("Inserted {$apps} cheque applications.");

        $unresolvedCustomer = DB::table('cheques')->whereNotNull('ar_payment_item_id')->whereNull('customer_id')->count();
        if ($unresolvedCustomer > 0) {
            $this->warn("{$unresolvedCustomer} migrated cheques have an unresolved customer.");
        }

        return self::SUCCESS;
    }
}
