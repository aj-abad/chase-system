<?php

namespace App\Console\Commands\Etl;

use App\Models\Item;
use App\Models\StockReceiving;
use App\Models\StockReceivingBatch;
use App\Models\StockReceivingItem;

class EtlStockReceivings extends EtlCommand
{
    protected $signature = 'etl:stock-receivings {--fresh}';

    protected $description = 'ETL legacy stock receivings (TRR1/TRR2/TRR4)';

    protected function legacyTable(): string
    {
        return 'TRR1';
    }

    protected function model(): string
    {
        return StockReceiving::class;
    }

    protected function transformRow(object $row): array
    {
        return [];
    }

    public function handle(): int
    {
        $this->loadUserMap();
        $this->loadSupplierMap(); // TRR1/TRR2 SUPPCODE → suppliers.code (else supplier_id stays null)

        if ($this->option('fresh')) {
            $this->truncateModels([
                StockReceivingBatch::class,
                StockReceivingItem::class,
                StockReceiving::class,
            ]);
        }

        $now = now()->toDateTimeString();

        // TRR1 → stock_receivings
        $this->info('Migrating TRR1 (stock receivings)...');
        $this->migrateTable('TRR1', StockReceiving::class, 'DOCNO', 1000, function ($row) use ($now) {
            $suppCode = $this->trimOrNull($row->SUPPCODE);

            return [
                'id' => $row->DOCNO,
                'rr_date' => $this->legacyDate($row->RRDATE),
                'po_number' => $this->nullIfZero($row->PONO),
                'po_date' => $this->legacyDate($row->PODATE),
                'po_qty' => $row->POQTY,
                'ref_no' => $this->trimOrNull($row->REFNO),
                'ref_date' => $this->legacyDate($row->REFDATE),
                'ref_type' => $row->REFTYPE,
                'location' => $this->trimOrNull($row->LOCATION),
                'supplier_id' => $this->resolveSupplierId($suppCode),
                'terms' => $row->TERMS,
                'remarks' => $this->trimOrNull($row->REMARKS),
                'rr_amount' => $row->RRAMT,
                'rr_vat' => $row->RRVAT,
                'rr_qty' => $row->RRQTY,
                'po_amount' => $row->POAMT,
                'pay_amount' => $row->PAYAMT,
                'return_amount' => $row->RETAMT,
                'item_amount' => $row->ITEMAMT,
                'item_add_amount' => $row->IADDAMT,
                'doc_status_id' => $this->resolveDocStatusId($row->DOCSTAT),
                'pay_term' => $this->trimOrNull($row->PAYTERM),
                'pay_status_id' => $this->resolvePayStatusId($row->PAYSTAT),
                'doc_type' => $this->trimOrNull($row->DOCTYPE),
                'vat_type' => $row->VATTYPE,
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

        $headerMap = $this->buildMap(StockReceiving::class, 'id', 'id');
        $itemMap = $this->buildMap(Item::class, 'id', 'code', fn ($q) => $q->whereNotNull('code'));

        // TRR2 → stock_receiving_items
        $this->info('Migrating TRR2 (stock receiving items)...');
        // Order by DOCNO (indexed via KEYDOCNO) instead of RECNO.
        $this->migrateTable('TRR2', StockReceivingItem::class, ['DOCNO', 'RECNO'], 2000, function ($row) use ($headerMap, $itemMap, $now) {
            $headerId = $headerMap[$row->DOCNO] ?? null;
            if ($headerId === null) {
                return null;
            }

            $itemCode = $this->trimOrNull($row->ITEMCODE);

            return [
                'stock_receiving_id' => $headerId,
                'line_number' => $row->RECNO,
                'item_id' => $itemCode ? ($itemMap[$itemCode] ?? null) : null,
                'item_description' => $this->trimOrNull($row->ITEMDESC),
                'qty' => $row->QTY,
                'uom' => $this->trimOrNull($row->UOM),
                'conversion' => $row->CONV,
                'rr_unit_cost' => $row->RRUCOST,
                'rr_gross_cost' => $row->RRGCOST,
                'discount_1' => $row->DISC1,
                'discount_2' => $row->DISC2,
                'discount_3' => $row->DISC3,
                'discount_4' => $row->DISC4,
                'discount_5' => $row->DISC5,
                'discount_additional' => $this->trimOrNull($row->DISCA),
                'rr_item_cost' => $row->RRICOST,
                'add_amount' => $row->ADDAMT,
                'vat' => $row->VAT,
                'order_uom' => $this->trimOrNull($row->ORDUOM),
                'order_conversion' => $row->ORDCONV,
                'net_cost' => $row->NETCOST,
                'unit_net_cost' => $row->UNETCOST,
                'po_cost' => $row->POCOST,
                'po_qty' => $row->POQTY,
                'po_uom' => $this->trimOrNull($row->POUOM),
                'po_conversion' => $row->POCONV,
                'po_amount' => $row->POAMT,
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
                'tag' => $this->trimOrNull($row->TAG),
                'is_processed' => (bool) ($row->PTAG ?? false),
                'created_at' => $now,
                'updated_at' => $now,
            ];
        });

        // TRR4 → stock_receiving_batches
        $this->info('Migrating TRR4 (stock receiving batches)...');
        $this->migrateTable('TRR4', StockReceivingBatch::class, ['DOCNO', 'RECNO'], 2000, function ($row) use ($headerMap, $itemMap, $now) {
            $headerId = $headerMap[$row->DOCNO] ?? null;
            if ($headerId === null) {
                return null;
            }

            $itemCode = $this->trimOrNull($row->ITEMCODE);

            return [
                'stock_receiving_id' => $headerId,
                'line_number' => $row->RECNO,
                'item_id' => $itemCode ? ($itemMap[$itemCode] ?? null) : null,
                'item_description' => $this->trimOrNull($row->ITEMDESC),
                'qty' => $row->QTY,
                'uom' => $this->trimOrNull($row->UOM),
                'conversion' => $row->CONV,
                'unit_cost' => $row->UNITCOST,
                'item_cost' => $row->ITEMCOST,
                'created_at' => $now,
                'updated_at' => $now,
            ];
        });

        return self::SUCCESS;
    }
}
