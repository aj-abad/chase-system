<?php

namespace App\Console\Commands\Etl;

use App\Models\DamageMemo;
use App\Models\DamageMemoDetail;
use App\Models\DamageMemoItem;
use App\Models\Item;
use App\Models\Supplier;

class EtlDamageMemos extends EtlCommand
{
    protected $signature = 'etl:damage-memos {--fresh}';

    protected $description = 'ETL legacy damage memos (TDM1/TDM2/TDM3)';

    protected function legacyTable(): string
    {
        return 'TDM1';
    }

    protected function model(): string
    {
        return DamageMemo::class;
    }

    protected function transformRow(object $row): array
    {
        return [];
    }

    public function handle(): int
    {
        $this->loadUserMap();
        $this->loadSupplierMap(); // SUPPCODE → suppliers.code (else supplier_id stays null)

        $itemMap = $this->buildMap(Item::class, 'id', 'code', fn ($q) => $q->whereNotNull('code'));

        if ($this->option('fresh')) {
            $this->truncateModels([
                DamageMemoDetail::class,
                DamageMemoItem::class,
                DamageMemo::class,
            ]);
        }

        $now = now()->toDateTimeString();

        // TDM1 → damage_memos
        $this->info('Migrating TDM1 (damage memos)...');
        $this->migrateTable('TDM1', DamageMemo::class, 'DOCNO', 1000, function ($row) use ($now) {
            $suppCode = $this->trimOrNull($row->SUPPCODE);

            return [
                'id' => $row->DOCNO,
                'doc_date' => $this->legacyDate($row->DMDATE),
                'rr_no' => $this->nullIfZero($row->RRNO),
                'rr_date' => $this->legacyDate($row->RRDATE),
                'rr_amount' => $row->RRAMT,
                'ref_no' => $this->trimOrNull($row->REFNO),
                'ref_date' => $this->legacyDate($row->REFDATE),
                'location' => $this->trimOrNull($row->LOCATION),
                'doc_status_id' => $this->resolveDocStatusId($row->DOCSTAT),
                'doc_type' => $this->trimOrNull($row->DOCTYPE),
                'pay_status_id' => $this->resolvePayStatusId($row->PAYSTAT),
                'remarks' => $this->trimOrNull($row->REMARKS),
                'supplier_id' => $this->resolveSupplierId($suppCode),
                // supplier_name dropped in Phase 2.2 — name lives in suppliers table
                'gross_amount' => $row->GROSSAMT,
                'discount_code' => $this->nullIfZero($row->DISCCODE),
                'percent_discount_1' => $row->PDISC1,
                'percent_discount_2' => $row->PDISC2,
                'percent_discount_3' => $row->PDISC3,
                'percent_discount_4' => $row->PDISC4,
                'percent_discount_5' => $row->PDISC5,
                'additional_discount' => $row->ADISC,
                'item_amount' => $row->ITEMAMT,
                'dm_amount' => $row->DMAMT,
                'dm_vat' => $row->DMVAT,
                'dm_qty' => $row->DMQTY,
                'dm_cost' => $row->DMCOST,
                'discount_amount' => $row->DISCAMT,
                'item_discount_amount' => $row->IDISCAMT,
                'pick_amount' => $row->PICKAMT,
                'pick_qty' => $row->PICKQTY,
                'posted_by_id' => $this->resolveUserId($row->POSTEDUSER),
                'posted_at' => $this->nullIfZero($row->POSTEDDATE)
                    ? $this->legacyDateTime($row->POSTEDDATE, $row->POSTEDTIME)
                    : null,
                'printed_by_id' => $this->resolveUserId($row->PRINTEDUSER),
                'printed_at' => $this->nullIfZero($row->PRINTEDDATE)
                    ? $this->legacyDateTime($row->PRINTEDDATE, $row->PRINTEDTIME)
                    : null,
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

        $headerMap = $this->buildMap(DamageMemo::class, 'id', 'id');

        // TDM2 → damage_memo_items
        $this->info('Migrating TDM2 (damage memo items)...');
        $this->migrateTable('TDM2', DamageMemoItem::class, ['DOCNO', 'RECNO'], 1000, function ($row) use ($headerMap, $itemMap, $now) {
            $headerId = $headerMap[$row->DOCNO] ?? null;
            if ($headerId === null) {
                return null;
            }

            $itemCode = $this->trimOrNull($row->ITEMCODE);

            return [
                'damage_memo_id' => $headerId,
                'line_number' => $row->RECNO,
                'dm_date' => $this->legacyDate($row->DMDATE),
                'rr_no' => $this->nullIfZero($row->RRNO),
                'rr_date' => $this->legacyDate($row->RRDATE),
                'item_id' => $itemCode ? ($itemMap[$itemCode] ?? null) : null,
                'item_description' => $this->trimOrNull($row->ITEMDESC),
                'qty' => $row->QTY,
                'uom' => $this->trimOrNull($row->UOM),
                'conversion' => $row->CONV,
                'price' => $row->PRICE,
                'amount' => $row->AMOUNT,
                'gross' => $row->GROSS,
                'vat' => $row->VAT,
                'discount_code' => $this->nullIfZero($row->DISCCODE),
                'discount_1' => $row->DISC1,
                'discount_2' => $row->DISC2,
                'discount_3' => $row->DISC3,
                'discount_4' => $row->DISC4,
                'discount_5' => $row->DISC5,
                'discount_additional' => $row->DISCA,
                'discount_amount' => $row->DISCAMT,
                'net_cost' => $row->NETCOST,
                'unit_net_cost' => $row->UNETCOST,
                'rr_qty' => $row->RRQTY,
                'rr_conversion' => $row->RRCONV,
                'return_type' => $this->trimOrNull($row->RETTYPE),
                'location' => $this->trimOrNull($row->LOCATION),
                'supplier_id' => $this->resolveSupplierId($row->SUPPCODE),
                'supplier_cost' => $row->SUPPCOST,
                'department' => $this->nullIfZero($row->DEPT),
                'classification' => $this->nullIfZero($row->CLASST),
                'category' => $this->nullIfZero($row->CATEGORY),
                'sub_category' => $this->nullIfZero($row->SUBCAT),
                'item_type' => $this->trimOrNull($row->ITEMTYPE),
                'taxable' => $row->TAXABLE,
                'with_serial' => $row->WITHSERIAL,
                'with_expiry' => $row->WITHEXPIRY,
                'serial_no' => $this->trimOrNull($row->SERIALNO),
                'lot_no' => $this->trimOrNull($row->LOTNO),
                'expiry' => $this->legacyDate($row->EXPIRY),
                'tag' => $this->trimOrNull($row->TAG),
                'is_processed' => (bool) ($row->PTAG ?? false),
                'rr_rec_no' => $this->nullIfZero($row->RRRECNO),
                'created_at' => $now,
                'updated_at' => $now,
            ];
        });

        // TDM3 → damage_memo_details
        $this->info('Migrating TDM3 (damage memo details)...');
        $this->migrateTable('TDM3', DamageMemoDetail::class, ['DOCNO', 'RECNO'], 1000, function ($row) use ($headerMap, $itemMap, $now) {
            $headerId = $headerMap[$row->DOCNO] ?? null;
            if ($headerId === null) {
                return null;
            }

            $itemCode = $this->trimOrNull($row->ITEMCODE);

            return [
                'damage_memo_id' => $headerId,
                'line_number' => $row->RECNO,
                'item_id' => $itemCode ? ($itemMap[$itemCode] ?? null) : null,
                'item_description' => $this->trimOrNull($row->ITEMDESC),
                'qty' => $row->QTY,
                'uom' => $this->trimOrNull($row->UOM),
                'conversion' => $row->CONV,
                'unit_cost' => $row->UNITCOST,
                'item_cost' => $row->ITEMCOST,
                'scanned_by_id' => $this->resolveUserId($row->SCANNEDUSER),
                'scanned_at' => $this->nullIfZero($row->SCANNEDDATE)
                    ? $this->legacyDateTime($row->SCANNEDDATE, $row->SCANNEDTIME)
                    : null,
                'created_at' => $now,
                'updated_at' => $now,
            ];
        });

        return self::SUCCESS;
    }
}
