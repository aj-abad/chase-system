<?php

namespace App\Services;

use Illuminate\Support\Facades\DB;

/**
 * Resolves the sales_invoice_id FK on AR line tables.
 *
 * The legacy AR tables (ARL2 / ARP2) store the invoice's UNIQUE document number
 * (DOCNO = sales_invoices.id) in their `si_number` column — NOT the printed
 * SINO (which is non-unique). So the link is an exact 1:1 join on id; the old
 * si_number→si_number lookup matched the wrong, non-unique field. Idempotent — called by
 * EtlArLedgers / EtlArPayments after load and usable as a standalone backfill.
 */
class ArInvoiceLinker
{
    /** Resolve ar_ledger_items.sales_invoice_id. Returns rows updated. */
    public static function linkLedgerItems(): int
    {
        return DB::update(<<<'SQL'
            UPDATE ar_ledger_items ali
            SET sales_invoice_id = si.id
            FROM sales_invoices si
            WHERE si.id = ali.si_number
              AND ali.si_number IS NOT NULL
              AND ali.sales_invoice_id IS DISTINCT FROM si.id
        SQL);
    }

    /** Resolve ar_payment_items.sales_invoice_id (si_number is varchar → digits only). */
    public static function linkPaymentItems(): int
    {
        return DB::update(<<<'SQL'
            UPDATE ar_payment_items api
            SET sales_invoice_id = si.id
            FROM sales_invoices si
            WHERE si.id = NULLIF(regexp_replace(api.si_number, '[^0-9]', '', 'g'), '')::int
              AND api.si_number IS NOT NULL AND api.si_number <> ''
              AND api.sales_invoice_id IS DISTINCT FROM si.id
        SQL);
    }

    /** Run both. Returns ['ledger_items' => n, 'payment_items' => n]. */
    public static function linkAll(): array
    {
        return [
            'ledger_items' => self::linkLedgerItems(),
            'payment_items' => self::linkPaymentItems(),
        ];
    }
}
