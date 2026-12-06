<?php

namespace App\Console\Commands\Etl;

use App\Models\ArLedger;
use App\Models\ArLedgerItem;

class EtlArLedgers extends EtlCommand
{
    protected $signature = 'etl:ar-ledgers {--fresh}';

    protected $description = 'ETL legacy AR ledgers (ARL1/ARL2)';

    protected function legacyTable(): string
    {
        return 'ARL1';
    }

    protected function model(): string
    {
        return ArLedger::class;
    }

    protected function transformRow(object $row): array
    {
        return [];
    }

    public function handle(): int
    {
        $this->loadUserMap();

        if ($this->option('fresh')) {
            $this->truncateModels([ArLedgerItem::class, ArLedger::class]);
        }

        $now = now()->toDateTimeString();

        // ARL1 → ar_ledgers
        $this->info('Migrating ARL1 (AR ledgers)...');
        $this->migrateTable('ARL1', ArLedger::class, 'DOCNO', 1000, function ($row) use ($now) {
            return [
                'id' => $row->DOCNO,
                'doc_status_id' => $this->resolveDocStatusId($row->DOCSTAT),
                'collector_code' => $this->trimOrNull($row->COLLCODE),
                'collector_name' => $this->trimOrNull($row->COLLNAME),
                'route_id' => $this->resolveRouteId($row->ROUTE),
                'total_si' => $row->TOTALSI,
                'total_collection' => $row->TOTALCOLL,
                'arp_no' => $this->nullIfZero($row->ARPNO),
                'arp_date' => $this->legacyDate($row->ARPDATE),
                'rs_no' => $this->nullIfZero($row->RSNO),
                'rs_tag' => $this->normalizeTagBool($row->RSTAG),
                'posted_by_id' => $this->resolveUserId($row->POSTEDUSER),
                'posted_at' => $this->legacyDateTime($row->POSTEDDATE, $row->POSTEDTIME),
                'created_by' => $this->resolveUserId($row->CREATEDUSER),
                'updated_by' => $row->UPDATEDUSER !== null
                    ? $this->resolveUserId((string) $row->UPDATEDUSER)
                    : null,
                'created_at' => $this->legacyDateTime($row->CREATEDDATE, $row->CREATEDTIME) ?? $now,
                'updated_at' => $this->legacyDateTime($row->UPDATEDDATE, $row->UPDATEDTIME) ?? $now,
            ];
        });

        $headerMap = $this->buildMap(ArLedger::class, 'id', 'id');

        // ARL2 → ar_ledger_items
        $this->info('Migrating ARL2 (AR ledger items)...');
        $this->migrateTable('ARL2', ArLedgerItem::class, ['ARLNO', 'SINO'], 1000, function ($row) use ($headerMap, $now) {
            $headerId = $headerMap[$row->ARLNO] ?? null;
            if ($headerId === null) {
                return null;
            }

            return [
                'ar_ledger_id' => $headerId,
                'si_number' => $row->SINO,
                'doc_date' => $this->legacyDate($row->DOCDATE),
                'si_date' => $this->legacyDate($row->SIDATE),
                'customer_code' => $this->legacyCustomerCode($row->CUSTCODE),
                'company' => $this->trimOrNull($row->COMPANY),
                'salesman_id' => $this->resolveSalesmanId($row->SMANCODE),
                'remarks' => $this->trimOrNull($row->REMARKS),
                'si_amount' => $row->SIAMT,
                'si_vat' => $row->SIVAT,
                'si_qty' => $row->SIQTY,
                'si_cost' => $row->SICOST,
                'is_processed' => (bool) ($row->PTAG ?? false),
                'return_amount' => $row->RETAMT,
                'pay_amount' => $row->PAYAMT,
                'balance' => $row->BALANCE,
                'pay_status_id' => $this->resolvePayStatusId($row->PAYSTAT),
                'payment_method' => $this->trimOrNull($row->PAYTYPE),
                'payment_method_amount' => $row->PAYTYPAMT,
                'pay_ref_no' => $this->trimOrNull($row->PAYREFNO),
                'pay_ref_date' => $this->legacyDate($row->PAYREFDATE),
                'pay_reference' => $this->trimOrNull($row->PAYREFERENCE),
                'ar_do' => $this->trimOrNull($row->ARDO),
                'created_by' => $this->resolveUserId($row->CREATEDUSER),
                'updated_by' => $this->resolveUserId($row->UPDATEDUSER),
                'deleted_at' => $this->nullIfZero($row->CANCELLEDDATE)
                    ? $this->legacyDateTime($row->CANCELLEDDATE, $row->CANCELLEDTIME)
                    : null,
                'cancelled_reason' => $this->trimOrNull($row->CANCELLEDREASON),
                'created_at' => $this->legacyDateTime($row->CREATEDDATE, $row->CREATEDTIME) ?? $now,
                'updated_at' => $this->legacyDateTime($row->UPDATEDDATE, $row->UPDATEDTIME) ?? $now,
            ];
        });

        // Resolve the sales_invoice_id FK (si_number alone is non-unique).
        $this->info('Resolving ar_ledger_items.sales_invoice_id...');
        $linked = \App\Services\ArInvoiceLinker::linkLedgerItems();
        $this->info("  linked {$linked} ledger items to invoices");

        return self::SUCCESS;
    }
}
