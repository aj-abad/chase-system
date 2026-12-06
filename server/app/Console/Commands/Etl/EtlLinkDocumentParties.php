<?php

namespace App\Console\Commands\Etl;

use App\Models\SalesInvoice;
use Illuminate\Support\Facades\DB;

/**
 * Backfill the salesman, supplier and customer-group links on the sales
 * invoices and credit memos — headers and lines — from the legacy codes.
 *
 * Both transaction ETLs override handle() and, before the resolvers learned to
 * load their own maps, resolved every SMANCODE / SCODE / SUPPCODE / CUSTGRP
 * against an empty array: every migrated invoice and memo carried no salesman,
 * no line supplier and no customer group. The salesman in particular lives on
 * the LINE in legacy (TSI2.SCODE is filled on 99.9% of lines; TSI1.SMANCODE on
 * 120 invoices out of 893K), so the sales-by-salesman reports read nothing.
 *
 * Re-reads the legacy keys, resolves them, and applies them in bulk through a
 * temp table — one UPDATE ... FROM per target, touching only rows whose values
 * would change. Idempotent; a fresh `etl:all` no longer needs it.
 */
class EtlLinkDocumentParties extends EtlCommand
{
    protected $signature = 'etl:link-document-parties {--fresh : Accepted for etl:all parity; this backfill is idempotent}';

    protected $description = 'Backfill salesman_id / supplier_id / customer_group_id on sales invoices, credit memos and their lines from the legacy codes';

    private const CHUNK = 50000;

    protected function legacyTable(): string
    {
        return 'TSI1';
    }

    protected function model(): string
    {
        return SalesInvoice::class;
    }

    protected function transformRow(object $row): array
    {
        return [];
    }

    public function handle(): int
    {
        $this->loadSupplierMap();
        $this->loadSalesmanMap();
        $this->loadCustomerGroupMap();

        $this->linkHeaders('TSI1', 'sales_invoices');
        $this->linkLines('TSI2', 'sales_invoice_items', 'sales_invoice_id');
        $this->linkHeaders('TCM1', 'credit_memos');
        $this->linkLines('TCM2', 'credit_memo_items', 'credit_memo_id');

        return self::SUCCESS;
    }

    /** Header: SMANCODE → salesman_id, CUSTGRP → customer_group_id, keyed by DOCNO = id. */
    private function linkHeaders(string $legacyTable, string $table): void
    {
        DB::statement('DROP TABLE IF EXISTS etl_link_headers');
        DB::statement('CREATE TEMP TABLE etl_link_headers (doc_no integer PRIMARY KEY, salesman_id integer, customer_group_id integer)');

        $read = 0;
        $this->legacyChunk($legacyTable, 'DOCNO', self::CHUNK, function ($rows) use (&$read) {
            $batch = [];
            foreach ($rows as $row) {
                $batch[] = [
                    'doc_no' => (int) $row->DOCNO,
                    'salesman_id' => $this->resolveSalesmanId($row->SMANCODE),
                    'customer_group_id' => $this->resolveCustomerGroupId($row->CUSTGRP),
                ];
            }
            foreach (array_chunk($batch, 5000) as $slice) {
                DB::table('etl_link_headers')->insert($slice);
            }
            $read += count($batch);
        }, 'DOCNO, SMANCODE, CUSTGRP');

        $updated = DB::update(<<<SQL
            UPDATE {$table} h
               SET salesman_id = t.salesman_id,
                   customer_group_id = t.customer_group_id
              FROM etl_link_headers t
             WHERE h.id = t.doc_no
               AND (h.salesman_id IS DISTINCT FROM t.salesman_id
                    OR h.customer_group_id IS DISTINCT FROM t.customer_group_id)
        SQL);

        DB::statement('DROP TABLE IF EXISTS etl_link_headers');
        $this->info("{$table}: {$read} legacy headers read, {$updated} rows updated.");
    }

    /** Line: SUPPCODE → supplier_id, SCODE → salesman_id, keyed by (DOCNO, RECNO) = (header fk, line_number). */
    private function linkLines(string $legacyTable, string $table, string $headerColumn): void
    {
        DB::statement('DROP TABLE IF EXISTS etl_link_lines');
        DB::statement('CREATE TEMP TABLE etl_link_lines (doc_no integer, line_number integer, supplier_id integer, salesman_id integer, PRIMARY KEY (doc_no, line_number))');

        $read = 0;
        $this->legacyChunk($legacyTable, ['DOCNO', 'RECNO'], self::CHUNK, function ($rows) use (&$read) {
            $batch = [];
            foreach ($rows as $row) {
                $batch[] = [
                    'doc_no' => (int) $row->DOCNO,
                    'line_number' => (int) $row->RECNO,
                    'supplier_id' => $this->resolveSupplierId($row->SUPPCODE),
                    'salesman_id' => $this->resolveSalesmanId($row->SCODE),
                ];
            }
            foreach (array_chunk($batch, 5000) as $slice) {
                DB::table('etl_link_lines')->insertOrIgnore($slice);
            }
            $read += count($batch);
        }, 'DOCNO, RECNO, SUPPCODE, SCODE');

        $updated = DB::update(<<<SQL
            UPDATE {$table} l
               SET supplier_id = t.supplier_id,
                   salesman_id = t.salesman_id
              FROM etl_link_lines t
             WHERE l.{$headerColumn} = t.doc_no
               AND l.line_number = t.line_number
               AND (l.supplier_id IS DISTINCT FROM t.supplier_id
                    OR l.salesman_id IS DISTINCT FROM t.salesman_id)
        SQL);

        DB::statement('DROP TABLE IF EXISTS etl_link_lines');
        $this->info("{$table}: {$read} legacy lines read, {$updated} rows updated.");
    }
}
