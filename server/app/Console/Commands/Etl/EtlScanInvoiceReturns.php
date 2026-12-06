<?php

namespace App\Console\Commands\Etl;

use App\Models\Customer;
use App\Models\Item;
use App\Models\ScanInvoiceReturn;
use App\Models\ScanInvoiceReturnItem;

class EtlScanInvoiceReturns extends EtlCommand
{
    protected $signature = 'etl:scan-invoice-returns {--fresh}';

    protected $description = 'ETL legacy scan invoice returns (TSIXR1/TSIXR2)';

    protected function legacyTable(): string
    {
        return 'TSIXR1';
    }

    protected function model(): string
    {
        return ScanInvoiceReturn::class;
    }

    protected function transformRow(object $row): array
    {
        return [];
    }

    public function handle(): int
    {
        $this->loadUserMap();

        $customerMap = $this->buildMap(Customer::class, 'id', 'code', fn($q) => $q->whereNotNull('code'));

        if ($this->option('fresh')) {
            $this->truncateModels([ScanInvoiceReturnItem::class, ScanInvoiceReturn::class]);
        }

        $now = now()->toDateTimeString();

        $this->info('Migrating TSIXR1 (scan invoice returns)...');
        $this->migrateTable('TSIXR1', ScanInvoiceReturn::class, 'DOCNO', 1000, function ($row) use ($customerMap, $now) {
            $custCode = $this->legacyCustomerCode($row->CUSTCODE ?? null);
            $custCode = $custCode !== null ? rtrim($custCode, ',') : null;

            return [
                'id' => $row->DOCNO,
                'cm_date' => $this->legacyDate($row->CMDATE ?? null),
                'si_number' => $this->nullIfZero($row->SINO ?? null),
                'si_date' => $this->legacyDate($row->SIDATE ?? null),
                'si_amount' => $row->SIAMT ?? null,
                'ref_no' => $this->trimOrNull($row->REFNO ?? null),
                'ref_date' => $this->legacyDate($row->REFDATE ?? null),
                'doc_date' => $this->legacyDate($row->CMDATE ?? null),
                'customer_id' => $custCode ? ($customerMap[$custCode] ?? null) : null,
                'company' => $this->trimOrNull($row->COMPANY ?? null),
                'customer_group_id' => $this->resolveCustomerGroupId($row->CUSTGRP ?? null),
                'salesman_id' => $this->resolveSalesmanId($row->SMANCODE ?? null),
                'location' => $this->trimOrNull($row->LOCATION ?? null),
                'due_date' => $this->legacyDate($row->DUEDATE ?? null),
                'remarks' => $this->trimOrNull($row->REMARKS ?? null),
                'gross_amount' => $row->GROSSAMT ?? null,
                'disc_code' => $this->nullIfZero($row->DISCCODE ?? null),
                'pdisc_1' => $row->PDISC1 ?? null,
                'pdisc_2' => $row->PDISC2 ?? null,
                'pdisc_3' => $row->PDISC3 ?? null,
                'pdisc_4' => $row->PDISC4 ?? null,
                'pdisc_5' => $row->PDISC5 ?? null,
                'additional_disc' => $row->ADISC ?? null,
                'item_amount' => $row->ITEMAMT ?? null,
                'cm_amount' => $row->CMAMT ?? null,
                'cm_vat' => $row->CMVAT ?? null,
                'cm_qty' => $row->CMQTY ?? null,
                'cm_cost' => $row->CMCOST ?? null,
                'disc_amount' => $row->DISCAMT ?? null,
                'item_disc_amount' => $row->IDISCAMT ?? null,
                'doc_status_id' => $this->resolveDocStatusId($row->DOCSTAT ?? null),
                'doc_type' => $this->trimOrNull($row->DOCTYPE ?? null),
                'pay_status_id' => $this->resolvePayStatusId($row->PAYSTAT ?? null),
                'scan_tag' => $this->normalizeTagBool($row->SCANTAG ?? null),
                'posted_by_id' => $this->resolveUserId($row->POSTEDUSER ?? null),
                'posted_at' => $this->legacyDateTime($row->POSTEDDATE ?? null, $row->POSTEDTIME ?? null),
                'printed_by_id' => $this->resolveUserId($row->PRINTEDUSER ?? null),
                'printed_at' => $this->legacyDateTime($row->PRINTEDDATE ?? null, $row->PRINTEDTIME ?? null),
                'created_by' => $this->resolveUserId($row->CREATEDUSER ?? null),
                'updated_by' => $this->resolveUserId($row->UPDATEDUSER ?? null),
                'deleted_at' => $this->nullIfZero($row->CANCELLEDDATE ?? null)
                    ? $this->legacyDateTime($row->CANCELLEDDATE, $row->CANCELLEDTIME ?? null)
                    : null,
                'cancelled_reason' => $this->trimOrNull($row->CANCELLEDREASON ?? null),
                'created_at' => $this->legacyDateTime($row->CREATEDDATE ?? null, $row->CREATEDTIME ?? null) ?? $now,
                'updated_at' => $this->legacyDateTime($row->UPDATEDDATE ?? null, $row->UPDATEDTIME ?? null) ?? $now,
            ];
        });

        $headerMap = $this->buildMap(ScanInvoiceReturn::class, 'id', 'id');
        $itemMap = $this->buildMap(Item::class, 'id', 'code', fn($q) => $q->whereNotNull('code'));

        $this->info('Migrating TSIXR2 (scan invoice return items)...');
        $this->migrateTable('TSIXR2', ScanInvoiceReturnItem::class, ['DOCNO', 'RECNO'], 1000, function ($row) use ($headerMap, $itemMap, $now) {
            $headerId = $headerMap[$row->DOCNO] ?? null;
            if ($headerId === null) {
                return null;
            }

            $itemCode = $this->trimOrNull($row->ITEMCODE ?? null);

            return [
                'scan_invoice_return_id' => $headerId,
                'cm_date' => $this->legacyDate($row->CMDATE ?? null),
                'si_number' => $row->SINO ?? null,
                'si_date' => $this->legacyDate($row->SIDATE ?? null),
                'customer_code' => $this->legacyCustomerCode($row->CUSTCODE ?? null),
                'line_number' => $row->RECNO,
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
                'si_qty' => $row->SIQTY ?? null,
                'si_conversion' => $row->SICONV ?? null,
                'ret_type' => $this->trimOrNull($row->RETTYPE ?? null),
                'location' => $this->trimOrNull($row->LOCATION ?? null),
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
                'tag' => $this->trimOrNull($row->TAG ?? null),
                'is_processed' => (bool) ($row->PTAG ?? false),
                'si_rec_no' => $this->nullIfZero($row->SIRECNO ?? null),
                'created_at' => $now,
                'updated_at' => $now,
            ];
        });

        return self::SUCCESS;
    }
}
