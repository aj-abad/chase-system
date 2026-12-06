<?php

namespace App\Console\Commands\Etl;

use App\Models\Customer;
use App\Models\Item;
use App\Models\SalesInvoiceArchive;
use App\Models\SalesInvoiceItemExtension;

class EtlSalesInvoiceExtensions extends EtlCommand
{
    protected $signature = 'etl:sales-invoice-extensions {--fresh}';

    protected $description = 'ETL legacy SI extension tables (TSI1A/TSI2x4)';

    protected function legacyTable(): string
    {
        return 'TSI1A';
    }

    protected function model(): string
    {
        return SalesInvoiceArchive::class;
    }

    protected function transformRow(object $row): array
    {
        return [];
    }

    public function handle(): int
    {
        $this->loadUserMap();

        $customerMap = $this->buildMap(Customer::class, 'id', 'code', fn ($q) => $q->whereNotNull('code'));
        $itemMap = $this->buildMap(Item::class, 'id', 'code', fn ($q) => $q->whereNotNull('code'));

        if ($this->option('fresh')) {
            $this->truncateModels([
                SalesInvoiceItemExtension::class,
                SalesInvoiceArchive::class,
            ]);
        }

        $now = now()->toDateTimeString();

        // TSI1A -> sales_invoice_archives
        $this->info('Migrating TSI1A (sales invoice archives)...');
        $this->migrateTable('TSI1A', SalesInvoiceArchive::class, 'DOCNO', 1000, function ($row) use ($customerMap, $now) {
            $custCode = $this->legacyCustomerCode($row->CUSTCODE ?? null);
            $custCode = $custCode !== null ? rtrim($custCode, ',') : null;

            return [
                'legacy_doc_no' => $row->DOCNO,
                'doc_date' => $this->legacyDate($row->DOCDATE ?? null),
                'si_date' => $this->legacyDate($row->SIDATE ?? null),
                'si_number' => $this->nullIfZero($row->SINO ?? null),
                'del_date' => $this->legacyDate($row->DELDATE ?? null),
                'os_no' => $this->nullIfZero($row->OSNO ?? null),
                'os_date' => $this->legacyDate($row->OSDATE ?? null),
                'cr_no' => $this->nullIfZero($row->CRNO ?? null),
                'cr_date' => $this->legacyDate($row->CRDATE ?? null),
                'ref_no' => $this->trimOrNull($row->REFNO ?? null),
                'ref_date' => $this->legacyDate($row->REFDATE ?? null),
                'ref_type' => $this->trimOrNull($row->REFTYPE ?? null),
                'location' => $this->trimOrNull($row->LOCATION ?? null),
                'customer_id' => $custCode ? ($customerMap[$custCode] ?? null) : null,
                'company' => $this->trimOrNull($row->COMPANY ?? null),
                'customer_group_id' => $this->resolveCustomerGroupId($row->CUSTGRP ?? null),
                'salesman_id' => $this->resolveSalesmanId($row->SMANCODE ?? null),
                'vehicle' => $this->trimOrNull($row->VEHICLE ?? null),
                'vehicle_description' => $this->trimOrNull($row->VEHIDESC ?? null),
                'terms' => $this->trimOrNull($row->TERMS ?? null),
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
                'discount_tag_id' => $this->resolveDiscountTagId($this->trimOrNull($row->DISCTAG ?? null)),
                'item_amount' => $row->ITEMAMT ?? null,
                'si_amount' => $row->SIAMT ?? null,
                'si_vat' => $row->SIVAT ?? null,
                'si_qty' => $row->SIQTY ?? null,
                'si_cost' => $row->SICOST ?? null,
                'pay_amount' => $row->PAYAMT ?? null,
                'balance' => $row->BALANCE ?? null,
                'ret_amount' => $row->RETAMT ?? null,
                'dep_amount' => $row->DEPAMT ?? null,
                'ret_cost' => $row->RETCOST ?? null,
                'disc_amount' => $row->DISCAMT ?? null,
                'item_disc_amount' => $row->IDISCAMT ?? null,
                'doc_status_id' => $this->resolveDocStatusId($row->DOCSTAT ?? null),
                'pay_status_id' => $this->resolvePayStatusId($row->PAYSTAT ?? null),
                'pay_type' => $this->trimOrNull($row->PAYTYPE ?? null),
                'pay_type_amount' => $row->PAYTYPAMT ?? null,
                'pay_ref_no' => $this->trimOrNull($row->PAYREFNO ?? null),
                'pay_ref_date' => $this->legacyDate($row->PAYREFDATE ?? null),
                'pay_reference' => $this->trimOrNull($row->PAYREFERENCE ?? null),
                't6_doc' => $this->nullIfZero($row->T6DOC ?? null),
                'volume' => $row->VOLUME ?? null,
                'uom_volume' => $this->trimOrNull($row->UOMVOL ?? null),
                'weight' => $row->WEIGHT ?? null,
                'uom_weight' => $this->trimOrNull($row->UOMWGT ?? null),
                'com_self' => (bool) ($row->COMSELF ?? false),
                'created_by' => $this->resolveUserId($row->CREATEDUSER ?? null),
                'updated_by' => $this->resolveUserId($row->UPDATEDUSER ?? null),
                'posted_by_id' => $this->resolveUserId($row->POSTEDUSER ?? null),
                'posted_at' => $this->legacyDateTime($row->POSTEDDATE ?? null, $row->POSTEDTIME ?? null),
                'printed_by_id' => $this->resolveUserId($row->PRINTEDUSER ?? null),
                'printed_at' => $this->legacyDateTime($row->PRINTEDDATE ?? null, $row->PRINTEDTIME ?? null),
                'deleted_at' => $this->nullIfZero($row->CANCELLEDDATE ?? null)
                    ? $this->legacyDateTime($row->CANCELLEDDATE, $row->CANCELLEDTIME ?? null)
                    : null,
                'cancelled_reason' => $this->trimOrNull($row->CANCELLEDREASON ?? null),
                'ar_doc_no' => $this->trimOrNull($row->ARDO ?? null),
                'ar_user_id' => $this->resolveUserId($row->ARUSER ?? null),
                'ar_at' => $this->legacyDateTime($row->ARDATE ?? null, $row->ARTIME ?? null),
                'created_at' => $this->legacyDateTime($row->CREATEDDATE ?? null, $row->CREATEDTIME ?? null) ?? $now,
                'updated_at' => $this->legacyDateTime($row->UPDATEDDATE ?? null, $row->UPDATEDTIME ?? null) ?? $now,
            ];
        });

        // TSI2x4 -> sales_invoice_item_extensions
        $this->info('Migrating TSI2x4 (sales invoice item extensions)...');
        $this->migrateTable('TSI2x4', SalesInvoiceItemExtension::class, ['DOCNO', 'RECNO'], 1000, function ($row) use ($itemMap, $now) {
            $itemCode = $this->trimOrNull($row->ITEMCODE ?? null);

            return [
                'legacy_rec_no' => $row->RECNO,
                'doc_no' => $row->DOCNO ?? null,
                'si_date' => $this->legacyDate($row->SIDATE ?? null),
                'customer_code' => $this->legacyCustomerCode($row->CUSTCODE ?? null),
                'sales_invoice_item_id' => null,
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
                'discount_tag_id' => $this->resolveDiscountTagId($this->trimOrNull($row->DISCTAG ?? null)),
                'disc_str' => $this->trimOrNull($row->DISCSTR ?? null),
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
                's_code' => $this->trimOrNull($row->SCODE ?? null),
                's_desc' => $this->trimOrNull($row->SDESC ?? null),
                'transaction_type' => $this->trimOrNull($row->TRTYPE ?? null),
                'tag' => $this->trimOrNull($row->TAG ?? null),
                'is_processed' => (bool) ($row->PTAG ?? false),
                'created_at' => $now,
                'updated_at' => $now,
            ];
        });

        return self::SUCCESS;
    }
}
