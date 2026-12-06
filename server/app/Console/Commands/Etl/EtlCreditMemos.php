<?php

namespace App\Console\Commands\Etl;

use App\Models\CreditMemo;
use App\Models\CreditMemoItem;
use App\Models\Customer;
use App\Models\Item;

class EtlCreditMemos extends EtlCommand
{
    protected $signature = 'etl:credit-memos {--fresh}';

    protected $description = 'ETL legacy credit memos (TCM1/TCM2)';

    protected function legacyTable(): string
    {
        return 'TCM1';
    }

    protected function model(): string
    {
        return CreditMemo::class;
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
            $this->truncateModels([CreditMemoItem::class, CreditMemo::class]);
        }

        $now = now()->toDateTimeString();

        $this->info('Migrating TCM1 (credit memos)...');
        $this->migrateTable('TCM1', CreditMemo::class, 'DOCNO', 1000, function ($row) use ($customerMap, $now) {
            $custCode = $this->legacyCustomerCode($row->CUSTCODE);
            // Strip trailing commas (legacy data quirk, consistent with SI/OS)
            $custCode = $custCode !== null ? rtrim($custCode, ',') : null;

            return [
                'id' => $row->DOCNO,
                'cm_date' => $this->legacyDate($row->CMDATE),
                'si_number' => $row->SINO,
                'si_date' => $this->legacyDate($row->SIDATE),
                'si_amount' => $row->SIAMT,
                'ref_no' => $this->trimOrNull($row->REFNO),
                'ref_date' => $this->legacyDate($row->REFDATE),
                'location' => $this->trimOrNull($row->LOCATION),
                'customer_id' => $custCode ? ($customerMap[$custCode] ?? null) : null,
                'company' => $this->trimOrNull($row->COMPANY),
                'customer_group_id' => $this->resolveCustomerGroupId($row->CUSTGRP),
                'salesman_id' => $this->resolveSalesmanId($row->SMANCODE),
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
                'cm_amount' => $row->CMAMT,
                'cm_vat' => $row->CMVAT,
                'cm_qty' => $row->CMQTY,
                'cm_cost' => $row->CMCOST,
                'total_charge' => $row->TLCHARGE,
                'discount_amount' => $row->DISCAMT,
                'item_discount_amount' => $row->IDISCAMT,
                'doc_status_id' => $this->resolveDocStatusId($row->DOCSTAT),
                'doc_type' => $this->trimOrNull($row->DOCTYPE),
                'pay_status_id' => $this->resolvePayStatusId($row->PAYSTAT),
                'scan_tag' => $this->normalizeTagBool($row->SCANTAG),
                'van_delivery_doc' => $this->nullIfZero($row->T6DOC),
                'volume' => $row->VOLUME,
                'volume_uom' => $this->trimOrNull($row->UOMVOL),
                'weight' => $row->WEIGHT,
                'weight_uom' => $this->trimOrNull($row->UOMWGT),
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

        $headerMap = $this->buildMap(CreditMemo::class, 'id', 'id');
        $itemMap = $this->buildMap(Item::class, 'id', 'code', fn($q) => $q->whereNotNull('code'));

        $this->info('Migrating TCM2 (credit memo items)...');
        $this->migrateTable('TCM2', CreditMemoItem::class, ['DOCNO', 'RECNO'], 2000, function ($row) use ($headerMap, $itemMap, $now) {
            $headerId = $headerMap[$row->DOCNO] ?? null;
            if ($headerId === null) {
                return null;
            }

            $itemCode = $this->trimOrNull($row->ITEMCODE);

            return [
                'credit_memo_id' => $headerId,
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
                'si_qty' => $row->SIQTY,
                'si_conversion' => $row->SICONV,
                'return_type' => $this->trimOrNull($row->RETTYPE),
                'location' => $this->trimOrNull($row->LOCATION),
                'supplier_id' => $this->resolveSupplierId($row->SUPPCODE),
                'supplier_cost' => $row->SUPPCOST,
                'item_type' => $this->trimOrNull($row->ITEMTYPE),
                'taxable' => $row->TAXABLE,
                'with_serial' => $row->WITHSERIAL,
                'with_expiry' => $row->WITHEXPIRY,
                'serial_no' => $this->trimOrNull($row->SERIALNO),
                'lot_no' => $this->trimOrNull($row->LOTNO),
                'expiry' => $this->legacyDate($row->EXPIRY),
                'scan_qty' => $row->SCANQTY,
                'scan_conversion' => $row->SCANCONV,
                'tag' => $this->trimOrNull($row->TAG),
                'is_processed' => (bool) ($row->PTAG ?? false),
                'si_rec_no' => $row->SIRECNO,
                'salesman_id' => $this->resolveSalesmanId($row->SCODE),
                // salesman_desc dropped in Phase 2.3 — name lives in salesmen table
                'created_at' => $now,
                'updated_at' => $now,
            ];
        });

        return self::SUCCESS;
    }
}
