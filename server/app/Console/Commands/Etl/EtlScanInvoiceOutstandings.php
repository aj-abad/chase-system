<?php

namespace App\Console\Commands\Etl;

use App\Models\Item;
use App\Models\ScanInvoiceOutstanding;

class EtlScanInvoiceOutstandings extends EtlCommand
{
    protected $signature = 'etl:scan-invoice-outstandings {--fresh}';

    protected $description = 'ETL legacy scan invoice outstandings (TSIX2/TSIX2OS)';

    protected function legacyTable(): string
    {
        return 'TSIX2';
    }

    protected function model(): string
    {
        return ScanInvoiceOutstanding::class;
    }

    protected function transformRow(object $row): array
    {
        return [];
    }

    public function handle(): int
    {
        if ($this->option('fresh')) {
            $this->truncateModels([ScanInvoiceOutstanding::class]);
        }

        $itemMap = $this->buildMap(Item::class, 'id', 'code', fn($q) => $q->whereNotNull('code'));
        $now = now()->toDateTimeString();

        $this->info('Migrating TSIX2 (scan invoice outstandings)...');
        $this->migrateTable('TSIX2', ScanInvoiceOutstanding::class, ['DOCNO', 'RECNO'], 10000, function ($row) use ($itemMap, $now) {
            $itemCode = $this->trimOrNull($row->ITEMCODE ?? null);

            return [
                'source_table' => 'TSIX2',
                'legacy_doc_no' => $row->DOCNO,
                'doc_no' => $row->DOCNO,
                'si_date' => $this->legacyDate($row->SIDATE ?? null),
                'customer_code' => $this->legacyCustomerCode($row->CUSTCODE ?? null),
                'line_number' => $row->RECNO ?? null,
                'item_id' => $itemCode ? ($itemMap[$itemCode] ?? null) : null,
                'item_description' => $this->trimOrNull($row->ITEMDESC ?? null),
                'price_level' => $row->PRICELEVEL ?? null,
                'qty' => $row->QTY ?? null,
                'uom' => $this->trimOrNull($row->UOM ?? null),
                'conversion' => $row->CONV ?? null,
                'price' => $row->PRICE ?? null,
                'amount' => $row->AMOUNT ?? null,
                'gross' => $row->GROSS ?? null,
                'vat' => $row->VAT ?? null,
                'disc_code' => $row->DISCCODE ?? null,
                'disc_1' => $row->DISC1 ?? null,
                'disc_2' => $row->DISC2 ?? null,
                'disc_3' => $row->DISC3 ?? null,
                'disc_4' => $row->DISC4 ?? null,
                'disc_5' => $row->DISC5 ?? null,
                'disc_amount' => $row->DISCA ?? null,
                'disc_total' => $row->DISCAMT ?? null,
                'net_cost' => $row->NETCOST ?? null,
                'unit_net_cost' => $row->UNETCOST ?? null,
                'os_qty' => $row->OSQTY ?? null,
                'os_conversion' => $row->OSCONV ?? null,
                'ret_qty' => $row->RETQTY ?? null,
                'ret_conversion' => $row->RETCONV ?? null,
                'scan_qty' => $row->SCANQTY ?? null,
                'scan_conversion' => $row->SCANCONV ?? null,
                'supplier_id' => $this->resolveSupplierId($row->SUPPCODE ?? null),
                'supplier_cost' => $row->SUPPCOST ?? null,
                'department' => $this->nullIfZero($row->DEPT ?? null),
                'classification' => $this->nullIfZero($row->CLASST ?? null),
                'category' => $this->nullIfZero($row->CATEGORY ?? null),
                'sub_category' => $this->nullIfZero($row->SUBCAT ?? null),
                'item_type' => $this->trimOrNull($row->ITEMTYPE ?? null),
                'taxable' => (bool) ($row->TAXABLE ?? false),
                'with_serial' => (bool) ($row->WITHSERIAL ?? false),
                'with_expiry' => (bool) ($row->WITHEXPIRY ?? false),
                'serial_no' => $this->trimOrNull($row->SERIALNO ?? null),
                'lot_no' => $this->trimOrNull($row->LOTNO ?? null),
                'expiry' => $this->legacyDate($row->EXPIRY ?? null),
                'location' => $this->trimOrNull($row->LOCATION ?? null),
                'transaction_type' => $this->trimOrNull($row->TRTYPE ?? null),
                'weight' => $row->WEIGHT ?? null,
                'tag' => $this->trimOrNull($row->TAG ?? null),
                'is_processed' => (bool) ($row->PTAG ?? false),
                't6_doc' => null,
                'doc_type' => null,
                'list_tag' => null,
                'scanned_qty' => null,
                'stat' => null,
                'discount_tag_id' => null,
                'disc_str' => null,
                'salesman_id' => null,
                'created_at' => $now,
                'updated_at' => $now,
            ];
        });

        $this->info('Migrating TSIX2OS (scan invoice outstandings - OS)...');
        $this->migrateTable('TSIX2OS', ScanInvoiceOutstanding::class, ['T6DOC', 'RECNO'], 10000, function ($row) use ($itemMap, $now) {
            $itemCode = $this->trimOrNull($row->ITEMCODE ?? null);

            return [
                'source_table' => 'TSIX2OS',
                'legacy_doc_no' => $row->T6DOC ?? null,
                'doc_no' => $row->T6DOC ?? null,
                'si_date' => null,
                'customer_code' => null,
                'line_number' => $row->RECNO ?? null,
                'item_id' => $itemCode ? ($itemMap[$itemCode] ?? null) : null,
                'item_description' => $this->trimOrNull($row->ITEMDESC ?? null),
                'price_level' => null,
                'qty' => $row->QTY ?? null,
                'uom' => $this->trimOrNull($row->UOM ?? null),
                'conversion' => $row->CONV ?? null,
                'price' => null,
                'amount' => null,
                'gross' => null,
                'vat' => null,
                'disc_code' => $row->DISCCODE ?? null,
                'disc_1' => $row->DISC1 ?? null,
                'disc_2' => $row->DISC2 ?? null,
                'disc_3' => $row->DISC3 ?? null,
                'disc_4' => $row->DISC4 ?? null,
                'disc_5' => $row->DISC5 ?? null,
                'disc_amount' => $row->DISCA ?? null,
                'disc_total' => null,
                'net_cost' => null,
                'unit_net_cost' => null,
                'os_qty' => null,
                'os_conversion' => null,
                'ret_qty' => null,
                'ret_conversion' => null,
                'scan_qty' => null,
                'scan_conversion' => null,
                'supplier_id' => null,
                'supplier_cost' => null,
                'department' => null,
                'classification' => null,
                'category' => null,
                'sub_category' => null,
                'item_type' => null,
                'taxable' => false,
                'with_serial' => false,
                'with_expiry' => false,
                'serial_no' => null,
                'lot_no' => null,
                'expiry' => null,
                'location' => $this->trimOrNull($row->LOCATION ?? null),
                'transaction_type' => null,
                'weight' => null,
                'tag' => null,
                'is_processed' => false,
                't6_doc' => $row->T6DOC ?? null,
                'doc_type' => $this->trimOrNull($row->DOCTYPE ?? null),
                'list_tag' => $this->trimOrNull($row->LISTTAG ?? null),
                'scanned_qty' => $row->SCANNEDQTY ?? null,
                'stat' => $this->trimOrNull($row->STAT ?? null),
                'discount_tag_id' => $this->resolveDiscountTagId($this->trimOrNull($row->DISCTAG ?? null)),
                'disc_str' => $this->trimOrNull($row->DISCSTR ?? null),
                'salesman_id' => $this->resolveSalesmanId($row->SMANCODE ?? null),
                'created_at' => $now,
                'updated_at' => $now,
            ];
        });

        return self::SUCCESS;
    }
}
