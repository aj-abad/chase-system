<?php

namespace App\Console\Commands\Etl;

use App\Models\Customer;
use App\Models\Item;
use App\Models\SalesInvoice;
use App\Models\SalesInvoiceItem;

class EtlScanInvoices extends EtlCommand
{
    protected $signature = 'etl:scan-invoices {--fresh}';

    protected $description = 'ETL legacy scan invoices (TSIX1/TSIX2) into sales_invoices/sales_invoice_items';

    /** Added to TSIX1 DOCNO so scan invoices don't collide with TSI1 doc numbers (max ~894K). */
    private const DOC_NO_OFFSET = 10_000_000;

    protected function legacyTable(): string
    {
        return 'TSIX1';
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
            // Identify TSIX-origin rows by the doc-number offset band, NOT by
            // scan_tag: a NULL legacy SCANTAG normalises to NULL and would dodge a
            // scan_tag filter, leaving orphan headers that then collide on
            // re-insert (unique id).
            SalesInvoiceItem::whereHas('salesInvoice', fn ($q) => $q->where('id', '>=', self::DOC_NO_OFFSET))->delete();
            SalesInvoice::where('id', '>=', self::DOC_NO_OFFSET)->forceDelete();
            $this->info('Deleted scan invoice records from sales_invoices and sales_invoice_items');
        }

        $now = now()->toDateTimeString();

        $this->info('Migrating TSIX1 (scan invoices)...');
        $this->migrateTable('TSIX1', SalesInvoice::class, 'DOCNO', 1000, function ($row) use ($customerMap, $now) {
            // Skip TSIX1 rows that belong to other modules:
            //   TSIXTYPE='B' → supplier servicing (handled by EtlSupplierServicing → servicing_orders)
            //   TSIXTYPE='V' → van sales (will be moved to van_loadings; tracked separately)
            // Letting these flow into sales_invoices is the original misclassification
            // documented in docs/SUPPLIER_SERVICING_MIGRATION_PLAN.md.
            $tsixType = trim((string) ($row->TSIXTYPE ?? ''));
            if ($tsixType === 'B' || $tsixType === 'V') {
                return null;
            }

            $custCode = $this->legacyCustomerCode($row->CUSTCODE);
            $custCode = $custCode !== null ? rtrim($custCode, ',') : null;

            return [
                'id' => self::DOC_NO_OFFSET + $row->DOCNO,
                'doc_date' => $this->legacyDate($row->SIDATE),
                'si_number' => $row->DOCNO,
                'si_date' => $this->legacyDate($row->SIDATE),
                'delivery_date' => $this->legacyDate($row->DELDATE),
                'os_number' => $row->OSNO,
                'os_date' => $this->legacyDate($row->OSDATE),
                'ref_no' => $this->trimOrNull($row->REFNO),
                'ref_date' => $this->legacyDate($row->REFDATE),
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
                'volume' => $row->VOLUME,
                'volume_uom' => $this->trimOrNull($row->UOMVOL),
                'weight' => $row->WEIGHT,
                'weight_uom' => $this->trimOrNull($row->UOMWGT),
                // Never NULL: a NULL scan_tag would orphan the header from item
                // linking (headerMap below) AND leak this scan invoice into the
                // regular SI list (SalesInvoiceController filters whereNull).
                'scan_tag' => $this->normalizeTagBool($row->SCANTAG) ?? false,
                'tsix_type' => $row->TSIXTYPE,
                'picker' => $this->trimOrNull($row->PICKER),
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

        $headerMap = $this->buildMap(SalesInvoice::class, 'id', 'id', fn ($q) => $q->where('id', '>=', self::DOC_NO_OFFSET));
        $itemMap = $this->buildMap(Item::class, 'id', 'code', fn ($q) => $q->whereNotNull('code'));

        $this->info('Migrating TSIX2 (scan invoice items)...');
        $this->migrateTable('TSIX2', SalesInvoiceItem::class, ['DOCNO', 'RECNO'], 2000, function ($row) use ($headerMap, $itemMap, $now) {
            $headerId = $headerMap[self::DOC_NO_OFFSET + $row->DOCNO] ?? null;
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
                'net_cost' => $row->NETCOST,
                'unit_net_cost' => $row->UNETCOST,
                'os_qty' => $row->OSQTY,
                'return_qty' => $row->RETQTY,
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
