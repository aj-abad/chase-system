<?php

namespace App\Console\Commands\Etl;

use App\Models\Customer;
use App\Models\Item;
use App\Models\SalesInvoice;
use App\Models\SalesInvoiceItem;

class EtlSalesInvoices extends EtlCommand
{
    protected $signature = 'etl:sales-invoices {--fresh}';

    protected $description = 'ETL legacy sales invoices (TSI1/TSI2)';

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
        $this->loadUserMap();

        $customerMap = $this->buildMap(Customer::class, 'id', 'code', fn ($q) => $q->whereNotNull('code'));

        if ($this->option('fresh')) {
            $this->truncateModels([SalesInvoiceItem::class, SalesInvoice::class]);
        }

        $now = now()->toDateTimeString();

        $this->info('Migrating TSI1 (sales invoices)...');
        $this->migrateTable('TSI1', SalesInvoice::class, 'DOCNO', 10000, function ($row) use ($customerMap, $now) {
            $custCode = $this->legacyCustomerCode($row->CUSTCODE);
            $custCode = $custCode !== null ? rtrim($custCode, ',') : null;

            return [
                'id' => $row->DOCNO,
                'doc_date' => $this->legacyDate($row->DOCDATE),
                'si_number' => $row->SINO,
                'si_date' => $this->legacyDate($row->SIDATE),
                'delivery_date' => $this->legacyDate($row->DELDATE),
                'os_number' => $row->OSNO,
                'os_date' => $this->legacyDate($row->OSDATE),
                'cr_number' => $row->CRNO,
                'cr_date' => $this->legacyDate($row->CRDATE),
                'ref_no' => $this->trimOrNull($row->REFNO),
                'ref_date' => $this->legacyDate($row->REFDATE),
                'ref_type' => $row->REFTYPE,
                'location' => $this->trimOrNull($row->LOCATION),
                'customer_id' => $custCode ? ($customerMap[$custCode] ?? null) : null,
                'company' => $this->trimOrNull($row->COMPANY),
                'customer_group_id' => $this->resolveCustomerGroupId($row->CUSTGRP),
                'salesman_id' => $this->resolveSalesmanId($row->SMANCODE),
                'vehicle' => $this->trimOrNull($row->VEHICLE),
                'vehicle_description' => $this->trimOrNull($row->VEHIDESC),
                'terms' => $row->TERMS,
                'due_date' => $this->legacyDate($row->DUEDATE),
                'remarks' => $this->trimOrNull($row->REMARKS),
                'gross_amount' => $row->GROSSAMT,
                'discount_code' => $row->DISCCODE,
                'percent_discount_1' => $row->PDISC1,
                'percent_discount_2' => $row->PDISC2,
                'percent_discount_3' => $row->PDISC3,
                'percent_discount_4' => $row->PDISC4,
                'percent_discount_5' => $row->PDISC5,
                'additional_discount' => $row->ADISC,
                'discount_tag_id' => $this->resolveDiscountTagId($this->trimOrNull($row->DISCTAG)),
                'item_amount' => $row->ITEMAMT,
                'si_amount' => $row->SIAMT,
                'si_vat' => $row->SIVAT,
                'si_qty' => $row->SIQTY,
                'si_cost' => $row->SICOST,
                'pay_amount' => $row->PAYAMT,
                'balance' => $row->BALANCE,
                'return_amount' => $row->RETAMT,
                'deposit_amount' => $row->DEPAMT,
                'return_cost' => $row->RETCOST,
                'discount_amount' => $row->DISCAMT,
                'item_discount_amount' => $row->IDISCAMT,
                'doc_status_id' => $this->resolveDocStatusId($row->DOCSTAT),
                'pay_status_id' => $this->resolvePayStatusId($row->PAYSTAT),
                'pay_type' => $this->trimOrNull($row->PAYTYPE),
                'pay_type_amount' => $row->PAYTYPAMT,
                'pay_ref_no' => $this->trimOrNull($row->PAYREFNO),
                'pay_ref_date' => $this->legacyDate($row->PAYREFDATE),
                'pay_reference' => $this->trimOrNull($row->PAYREFERENCE),
                'van_delivery_doc' => $this->nullIfZero($row->T6DOC),
                'volume' => $row->VOLUME,
                'volume_uom' => $this->trimOrNull($row->UOMVOL),
                'weight' => $row->WEIGHT,
                'weight_uom' => $this->trimOrNull($row->UOMWGT),
                'company_id_legacy' => $row->COMSELF,
                'ar_do' => $this->trimOrNull($row->ARDO),
                'ar_code' => $this->trimOrNull($row->ARCODE),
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

        $headerMap = $this->buildMap(SalesInvoice::class, 'id', 'id');
        $itemMap = $this->buildMap(Item::class, 'id', 'code', fn ($q) => $q->whereNotNull('code'));

        $this->info('Migrating TSI2 (sales invoice items)...');
        $this->migrateTable('TSI2', SalesInvoiceItem::class, ['DOCNO', 'RECNO'], 10000, function ($row) use ($headerMap, $itemMap, $now) {
            $headerId = $headerMap[$row->DOCNO] ?? null;
            if ($headerId === null) {
                return null;
            }

            $itemCode = $this->trimOrNull($row->ITEMCODE);

            return [
                'sales_invoice_id' => $headerId,
                'line_number' => $row->RECNO,
                'item_id' => $itemCode ? ($itemMap[$itemCode] ?? null) : null,
                'item_description' => $this->trimOrNull($row->ITEMDESC),
                'price_level' => $row->PRICELEVEL,
                'qty' => $row->QTY,
                'uom' => $this->trimOrNull($row->UOM),
                'conversion' => $row->CONV,
                'price' => $row->PRICE,
                'amount' => $row->AMOUNT,
                'gross' => $row->GROSS,
                'vat' => $row->VAT,
                'discount_code' => $row->DISCCODE,
                'discount_1' => $row->DISC1,
                'discount_2' => $row->DISC2,
                'discount_3' => $row->DISC3,
                'discount_4' => $row->DISC4,
                'discount_5' => $row->DISC5,
                'discount_additional' => $row->DISCA,
                'discount_amount' => $row->DISCAMT,
                'discount_tag_id' => $this->resolveDiscountTagId($this->trimOrNull($row->DISCTAG)),
                'discount_string' => $this->trimOrNull($row->DISCSTR),
                'net_cost' => $row->NETCOST,
                'unit_net_cost' => $row->UNETCOST,
                'os_qty' => $row->OSQTY,
                'os_conversion' => $row->OSCONV,
                'return_qty' => $row->RETQTY,
                'return_conversion' => $row->RETCONV,
                'scan_qty' => $row->SCANQTY,
                'scan_conversion' => $row->SCANCONV,
                'supplier_id' => $this->resolveSupplierId($row->SUPPCODE),
                'supplier_cost' => $row->SUPPCOST,
                'item_type' => $this->trimOrNull($row->ITEMTYPE),
                'taxable' => $row->TAXABLE,
                'with_serial' => $row->WITHSERIAL,
                'with_expiry' => $row->WITHEXPIRY,
                'serial_no' => $this->trimOrNull($row->SERIALNO),
                'lot_no' => $this->trimOrNull($row->LOTNO),
                'expiry' => $this->legacyDate($row->EXPIRY),
                'location' => $this->trimOrNull($row->LOCATION),
                'salesman_id' => $this->resolveSalesmanId($row->SCODE),
                // salesman_desc dropped in Phase 2.3 — name lives in salesmen table
                'transaction_type' => $this->trimOrNull($row->TRTYPE),
                'tag' => $this->trimOrNull($row->TAG),
                'is_processed' => (bool) ($row->PTAG ?? false),
                'created_at' => $now,
                'updated_at' => $now,
            ];
        });

        return self::SUCCESS;
    }
}
