<?php

namespace App\Console\Commands\Etl;

use App\Models\Item;
use App\Models\LocationTransfer;
use App\Models\LocationTransferItem;
use App\Models\MiscStockIn;
use App\Models\MiscStockInItem;
use App\Models\MiscStockOut;
use App\Models\MiscStockOutItem;
use App\Models\StockAdjustment;
use App\Models\TransferIn;
use App\Models\TransferInItem;
use App\Models\TransferOut;
use App\Models\TransferOutItem;

class EtlStockMovements extends EtlCommand
{
    protected $signature = 'etl:stock-movements {--fresh}';

    protected $description = 'ETL legacy stock movements (TLT1/TLT2/TTI1/TTI2/TTO1/TTO2/TMSCI1/TMSCI2/TMSCO1/TMSCO2/TSA1)';

    protected function legacyTable(): string
    {
        return 'TLT1';
    }

    protected function model(): string
    {
        return LocationTransfer::class;
    }

    protected function transformRow(object $row): array
    {
        return [];
    }

    public function handle(): int
    {
        $this->loadUserMap();
        // The transfer documents' "branch" is a supplier (see resolveTransferParty);
        // the branch map was never loaded here, so every branch_id came out null.
        $this->loadSupplierMap();
        $this->loadBranchMap();

        $itemMap = $this->buildMap(Item::class, 'id', 'code', fn ($q) => $q->whereNotNull('code'));

        if ($this->option('fresh')) {
            $this->truncateModels([
                MiscStockOutItem::class,
                MiscStockOut::class,
                MiscStockInItem::class,
                MiscStockIn::class,
                TransferOutItem::class,
                TransferOut::class,
                TransferInItem::class,
                TransferIn::class,
                LocationTransferItem::class,
                LocationTransfer::class,
                StockAdjustment::class,
            ]);
        }

        $now = now()->toDateTimeString();

        // ─── Location Transfers ───

        // TLT1 → location_transfers
        $this->info('Migrating TLT1 (location transfers)...');
        $this->migrateTable('TLT1', LocationTransfer::class, 'DOCNO', 1000, function ($row) use ($now) {
            return [
                'id' => $row->DOCNO,
                'doc_date' => $this->legacyDate($row->LTDATE),
                'from_location' => $this->trimOrNull($row->LOCATION1),
                'to_location' => $this->trimOrNull($row->LOCATION2),
                'ref_no' => $this->trimOrNull($row->REFNO),
                'ref_date' => $this->legacyDate($row->REFDATE),
                'price_level' => $this->nullIfZero($row->PRCLVL),
                'doc_amount' => $row->LTAMT,
                'doc_vat' => $row->LTVAT,
                'doc_qty' => $row->LTQTY,
                'doc_type' => $this->trimOrNull($row->DOCTYPE),
                'doc_status_id' => $this->resolveDocStatusId($row->DOCSTAT),
                'remarks' => $this->trimOrNull($row->REMARKS),
                'posted_by_id' => $this->resolveUserId($row->POSTEDUSER),
                'posted_at' => $this->legacyDateTime($row->POSTEDDATE, $row->POSTEDTIME),
                'printed_by_id' => $this->resolveUserId($row->PRINTEDUSER),
                'printed_at' => $this->legacyDateTime($row->PRINTEDDATE, $row->PRINTEDTIME),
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

        $ltMap = $this->buildMap(LocationTransfer::class, 'id', 'id');

        // TLT2 → location_transfer_items
        $this->info('Migrating TLT2 (location transfer items)...');
        $this->migrateTable('TLT2', LocationTransferItem::class, ['DOCNO', 'RECNO'], 1000, function ($row) use ($ltMap, $itemMap, $now) {
            $headerId = $ltMap[$row->DOCNO] ?? null;
            if ($headerId === null) {
                return null;
            }

            $itemCode = $this->trimOrNull($row->ITEMCODE);

            return [
                'location_transfer_id' => $headerId,
                'line_number' => $row->RECNO,
                'item_id' => $itemCode ? ($itemMap[$itemCode] ?? null) : null,
                'item_description' => $this->trimOrNull($row->ITEMDESC),
                'qty' => $row->QTY,
                'uom' => $this->trimOrNull($row->UOM),
                'conversion' => $row->CONV,
                'unit_price' => $row->UNITPRICE,
                'item_price' => $row->ITEMPRICE,
                'unit_cost' => null,
                'item_cost' => null,
                'vat' => $row->VAT,
                'order_uom' => $this->trimOrNull($row->ORDUOM),
                'order_conversion' => $row->ORDCONV,
                'net_cost' => $row->NETCOST,
                'unit_net_cost' => $row->UNETCOST,
                'supplier_id' => $this->resolveSupplierId($row->SUPPCODE),
                'supplier_cost' => $row->SUPPCOST,
                'department' => $this->nullIfZero($row->DEPT),
                'classification' => $this->nullIfZero($row->CLASST),
                'category' => $this->nullIfZero($row->CATEGORY),
                'sub_category' => $this->nullIfZero($row->SUBCAT),
                'item_type' => $this->trimOrNull($row->ITEMTYPE),
                'taxable' => (bool) $row->TAXABLE,
                'with_serial' => (bool) $row->WITHSERIAL,
                'with_expiry' => (bool) $row->WITHEXPIRY,
                'serial_no' => $this->trimOrNull($row->SERIALNO),
                'lot_no' => $this->trimOrNull($row->LOTNO),
                'expiry' => $this->legacyDate($row->EXPIRY),
                'tag' => $this->trimOrNull($row->TAG),
                'is_processed' => (bool) $row->PTAG,
                'price_level' => $this->nullIfZero($row->PRICELEVEL),
                'secondary_qty' => $row->SQTY,
                'price_1' => $row->PRICE1,
                'price_2' => $row->PRICE2,
                'price_3' => $row->PRICE3,
                'price_4' => $row->PRICE4,
                'price_5' => $row->PRICE5,
                'price_6' => $row->PRICE6,
                'price_7' => $row->PRICE7,
                'price_8' => $row->PRICE8,
                'price_9' => $row->PRICE9,
                'price_10' => $row->PRICE10,
                'created_at' => $now,
                'updated_at' => $now,
            ];
        });

        // ─── Transfer Ins ───

        // TTI1 → transfer_ins
        $this->info('Migrating TTI1 (transfer ins)...');
        $this->migrateTable('TTI1', TransferIn::class, 'DOCNO', 1000, function ($row) use ($now) {
            return [
                'id' => $row->DOCNO,
                'doc_date' => $this->legacyDate($row->TIDATE),
                'transfer_out_no' => $this->nullIfZero($row->TONO),
                'transfer_out_date' => $this->legacyDate($row->TODATE),
                'ref_no' => $this->trimOrNull($row->REFNO),
                'ref_date' => $this->legacyDate($row->REFDATE),
                'location' => $this->trimOrNull($row->LOCATION),
                ...$this->resolveTransferParty($row->BRANCHCODE),
                'branch_location' => $this->trimOrNull($row->BRANCHLOC),
                'doc_price' => $row->TIPRICE,
                'doc_price_vat' => $row->TIPRICEVAT,
                'doc_qty' => $row->TIQTY,
                'doc_cost' => $row->TICOST,
                'doc_cost_vat' => $row->TICOSTVAT,
                'doc_status_id' => $this->resolveDocStatusId($row->DOCSTAT),
                'remarks' => $this->trimOrNull($row->REMARKS),
                'posted_by_id' => $this->resolveUserId($row->POSTEDUSER),
                'posted_at' => $this->legacyDateTime($row->POSTEDDATE, $row->POSTEDTIME),
                'printed_by_id' => $this->resolveUserId($row->PRINTEDUSER),
                'printed_at' => $this->legacyDateTime($row->PRINTEDDATE, $row->PRINTEDTIME),
                'sent_by_id' => $this->resolveUserId($row->SENTUSER),
                'sent_at' => $this->legacyDateTime($row->SENTDATE, $row->SENTTIME),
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

        $tiMap = $this->buildMap(TransferIn::class, 'id', 'id');

        // TTI2 → transfer_in_items
        $this->info('Migrating TTI2 (transfer in items)...');
        $this->migrateTable('TTI2', TransferInItem::class, ['DOCNO', 'RECNO'], 1000, function ($row) use ($tiMap, $itemMap, $now) {
            $headerId = $tiMap[$row->DOCNO] ?? null;
            if ($headerId === null) {
                return null;
            }

            $itemCode = $this->trimOrNull($row->ITEMCODE);

            return [
                'transfer_in_id' => $headerId,
                'line_number' => $row->RECNO,
                'item_id' => $itemCode ? ($itemMap[$itemCode] ?? null) : null,
                'item_description' => $this->trimOrNull($row->ITEMDESC),
                'qty' => $row->QTY,
                'uom' => $this->trimOrNull($row->UOM),
                'conversion' => $row->CONV,
                'unit_price' => $row->TIUPRICE,
                'item_price' => $row->TIIPRICE,
                'unit_cost' => $row->TIUCOST,
                'item_cost' => $row->TIICOST,
                'vat' => $row->VAT,
                'order_uom' => $this->trimOrNull($row->ORDUOM),
                'order_conversion' => $row->ORDCONV,
                'net_cost' => $row->NETCOST,
                'unit_net_cost' => $row->UNETCOST,
                'supplier_id' => $this->resolveSupplierId($row->SUPPCODE),
                'supplier_cost' => $row->SUPPCOST,
                'department' => $this->nullIfZero($row->DEPT),
                'classification' => $this->nullIfZero($row->CLASST),
                'category' => $this->nullIfZero($row->CATEGORY),
                'sub_category' => $this->nullIfZero($row->SUBCAT),
                'item_type' => $this->trimOrNull($row->ITEMTYPE),
                'taxable' => (bool) $row->TAXABLE,
                'with_serial' => (bool) $row->WITHSERIAL,
                'with_expiry' => (bool) $row->WITHEXPIRY,
                'serial_no' => $this->trimOrNull($row->SERIALNO),
                'lot_no' => $this->trimOrNull($row->LOTNO),
                'expiry' => $this->legacyDate($row->EXPIRY),
                'tag' => $this->trimOrNull($row->TAG),
                'is_processed' => (bool) $row->PTAG,
                'to_qty' => $row->TOQTY,
                'location' => $this->trimOrNull($row->LOCATION),
                'created_at' => $now,
                'updated_at' => $now,
            ];
        });

        // ─── Transfer Outs ───

        // TTO1 → transfer_outs
        $this->info('Migrating TTO1 (transfer outs)...');
        $this->migrateTable('TTO1', TransferOut::class, 'DOCNO', 1000, function ($row) use ($now) {
            return [
                'id' => $row->DOCNO,
                'doc_date' => $this->legacyDate($row->TODATE),
                'ref_no' => $this->trimOrNull($row->REFNO),
                'ref_date' => $this->legacyDate($row->REFDATE),
                'location' => $this->trimOrNull($row->LOCATION),
                ...$this->resolveTransferParty($row->BRANCHCODE),
                'branch_location' => $this->trimOrNull($row->BRANCHLOC),
                'doc_price' => $row->TOPRICE,
                'doc_price_vat' => $row->TOPRICEVAT,
                'doc_qty' => $row->TOQTY,
                'doc_cost' => $row->TOCOST,
                'doc_cost_vat' => $row->TOCOSTVAT,
                'doc_status_id' => $this->resolveDocStatusId($row->DOCSTAT),
                'remarks' => $this->trimOrNull($row->REMARKS),
                'posted_by_id' => $this->resolveUserId($row->POSTEDUSER),
                'posted_at' => $this->legacyDateTime($row->POSTEDDATE, $row->POSTEDTIME),
                'printed_by_id' => $this->resolveUserId($row->PRINTEDUSER),
                'printed_at' => $this->legacyDateTime($row->PRINTEDDATE, $row->PRINTEDTIME),
                'sent_by_id' => $this->resolveUserId($row->SENTUSER),
                'sent_at' => $this->legacyDateTime($row->SENTDATE, $row->SENTTIME),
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

        $toMap = $this->buildMap(TransferOut::class, 'id', 'id');

        // TTO2 → transfer_out_items
        $this->info('Migrating TTO2 (transfer out items)...');
        $this->migrateTable('TTO2', TransferOutItem::class, ['DOCNO', 'RECNO'], 1000, function ($row) use ($toMap, $itemMap, $now) {
            $headerId = $toMap[$row->DOCNO] ?? null;
            if ($headerId === null) {
                return null;
            }

            $itemCode = $this->trimOrNull($row->ITEMCODE);

            return [
                'transfer_out_id' => $headerId,
                'line_number' => $row->RECNO,
                'item_id' => $itemCode ? ($itemMap[$itemCode] ?? null) : null,
                'item_description' => $this->trimOrNull($row->ITEMDESC),
                'qty' => $row->QTY,
                'uom' => $this->trimOrNull($row->UOM),
                'conversion' => $row->CONV,
                'unit_price' => $row->TOUPRICE,
                'item_price' => $row->TOIPRICE,
                'unit_cost' => $row->TOUCOST,
                'item_cost' => $row->TOICOST,
                'vat' => $row->VAT,
                'order_uom' => $this->trimOrNull($row->ORDUOM),
                'order_conversion' => $row->ORDCONV,
                'net_cost' => $row->NETCOST,
                'unit_net_cost' => $row->UNETCOST,
                'supplier_id' => $this->resolveSupplierId($row->SUPPCODE),
                'supplier_cost' => $row->SUPPCOST,
                'department' => $this->nullIfZero($row->DEPT),
                'classification' => $this->nullIfZero($row->CLASST),
                'category' => $this->nullIfZero($row->CATEGORY),
                'sub_category' => $this->nullIfZero($row->SUBCAT),
                'item_type' => $this->trimOrNull($row->ITEMTYPE),
                'taxable' => (bool) $row->TAXABLE,
                'with_serial' => (bool) $row->WITHSERIAL,
                'with_expiry' => (bool) $row->WITHEXPIRY,
                'serial_no' => $this->trimOrNull($row->SERIALNO),
                'lot_no' => $this->trimOrNull($row->LOTNO),
                'expiry' => $this->legacyDate($row->EXPIRY),
                'tag' => $this->trimOrNull($row->TAG),
                'is_processed' => (bool) $row->PTAG,
                'location' => $this->trimOrNull($row->LOCATION),
                'created_at' => $now,
                'updated_at' => $now,
            ];
        });

        // ─── Misc Stock Ins ───

        // TMSCI1 → misc_stock_ins
        $this->info('Migrating TMSCI1 (misc stock ins)...');
        $this->migrateTable('TMSCI1', MiscStockIn::class, 'DOCNO', 1000, function ($row) use ($now) {
            return [
                'id' => $row->DOCNO,
                'doc_date' => $this->legacyDate($row->TIDATE),
                'transfer_out_no' => $this->nullIfZero($row->TONO),
                'transfer_out_date' => $this->legacyDate($row->TODATE),
                'ref_no' => $this->trimOrNull($row->REFNO),
                'ref_date' => $this->legacyDate($row->REFDATE),
                'location' => $this->trimOrNull($row->LOCATION),
                ...$this->resolveTransferParty($row->BRANCHCODE),
                'branch_location' => $this->trimOrNull($row->BRANCHLOC),
                'doc_price' => $row->TIPRICE,
                'doc_price_vat' => $row->TIPRICEVAT,
                'doc_qty' => $row->TIQTY,
                'doc_cost' => $row->TICOST,
                'doc_cost_vat' => $row->TICOSTVAT,
                'price_level' => $this->nullIfZero($row->PRCLVL),
                'doc_status_id' => $this->resolveDocStatusId($row->DOCSTAT),
                'remarks' => $this->trimOrNull($row->REMARKS),
                'posted_by_id' => $this->resolveUserId($row->POSTEDUSER),
                'posted_at' => $this->legacyDateTime($row->POSTEDDATE, $row->POSTEDTIME),
                'printed_by_id' => $this->resolveUserId($row->PRINTEDUSER),
                'printed_at' => $this->legacyDateTime($row->PRINTEDDATE, $row->PRINTEDTIME),
                'sent_by_id' => $this->resolveUserId($row->SENTUSER),
                'sent_at' => $this->legacyDateTime($row->SENTDATE, $row->SENTTIME),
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

        $msiMap = $this->buildMap(MiscStockIn::class, 'id', 'id');

        // TMSCI2 → misc_stock_in_items
        $this->info('Migrating TMSCI2 (misc stock in items)...');
        $this->migrateTable('TMSCI2', MiscStockInItem::class, ['DOCNO', 'RECNO'], 1000, function ($row) use ($msiMap, $itemMap, $now) {
            $headerId = $msiMap[$row->DOCNO] ?? null;
            if ($headerId === null) {
                return null;
            }

            $itemCode = $this->trimOrNull($row->ITEMCODE);

            return [
                'misc_stock_in_id' => $headerId,
                'line_number' => $row->RECNO,
                'item_id' => $itemCode ? ($itemMap[$itemCode] ?? null) : null,
                'item_description' => $this->trimOrNull($row->ITEMDESC),
                'qty' => $row->QTY,
                'uom' => $this->trimOrNull($row->UOM),
                'conversion' => $row->CONV,
                'unit_price' => $row->TIUPRICE,
                'item_price' => $row->TIIPRICE,
                'unit_cost' => $row->TIUCOST,
                'item_cost' => $row->TIICOST,
                'vat' => $row->VAT,
                'order_uom' => $this->trimOrNull($row->ORDUOM),
                'order_conversion' => $row->ORDCONV,
                'net_cost' => $row->NETCOST,
                'unit_net_cost' => $row->UNETCOST,
                'supplier_id' => $this->resolveSupplierId($row->SUPPCODE),
                'supplier_cost' => $row->SUPPCOST,
                'department' => $this->nullIfZero($row->DEPT),
                'classification' => $this->nullIfZero($row->CLASST),
                'category' => $this->nullIfZero($row->CATEGORY),
                'sub_category' => $this->nullIfZero($row->SUBCAT),
                'item_type' => $this->trimOrNull($row->ITEMTYPE),
                'taxable' => (bool) $row->TAXABLE,
                'with_serial' => (bool) $row->WITHSERIAL,
                'with_expiry' => (bool) $row->WITHEXPIRY,
                'serial_no' => $this->trimOrNull($row->SERIALNO),
                'lot_no' => $this->trimOrNull($row->LOTNO),
                'expiry' => $this->legacyDate($row->EXPIRY),
                'tag' => $this->trimOrNull($row->TAG),
                'is_processed' => (bool) $row->PTAG,
                'to_qty' => $row->TOQTY,
                'location' => $this->trimOrNull($row->LOCATION),
                'created_at' => $now,
                'updated_at' => $now,
            ];
        });

        // ─── Misc Stock Outs ───

        // TMSCO1 → misc_stock_outs
        $this->info('Migrating TMSCO1 (misc stock outs)...');
        $this->migrateTable('TMSCO1', MiscStockOut::class, 'DOCNO', 1000, function ($row) use ($now) {
            return [
                'id' => $row->DOCNO,
                'doc_date' => $this->legacyDate($row->TODATE),
                'ref_no' => $this->trimOrNull($row->REFNO),
                'ref_date' => $this->legacyDate($row->REFDATE),
                'location' => $this->trimOrNull($row->LOCATION),
                'branch_id' => $this->resolveBranchId($row->BRANCHCODE),
                'branch_location' => $this->trimOrNull($row->BRANCHLOC),
                'doc_price' => $row->TOPRICE,
                'doc_price_vat' => $row->TOPRICEVAT,
                'doc_qty' => $row->TOQTY,
                'doc_cost' => $row->TOCOST,
                'doc_cost_vat' => $row->TOCOSTVAT,
                'price_level' => $this->nullIfZero($row->PRCLVL),
                'doc_status_id' => $this->resolveDocStatusId($row->DOCSTAT),
                'remarks' => $this->trimOrNull($row->REMARKS),
                'posted_by_id' => $this->resolveUserId($row->POSTEDUSER),
                'posted_at' => $this->legacyDateTime($row->POSTEDDATE, $row->POSTEDTIME),
                'printed_by_id' => $this->resolveUserId($row->PRINTEDUSER),
                'printed_at' => $this->legacyDateTime($row->PRINTEDDATE, $row->PRINTEDTIME),
                'sent_by_id' => $this->resolveUserId($row->SENTUSER),
                'sent_at' => $this->legacyDateTime($row->SENTDATE, $row->SENTTIME),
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

        $msoMap = $this->buildMap(MiscStockOut::class, 'id', 'id');

        // TMSCO2 → misc_stock_out_items
        $this->info('Migrating TMSCO2 (misc stock out items)...');
        $this->migrateTable('TMSCO2', MiscStockOutItem::class, ['DOCNO', 'RECNO'], 1000, function ($row) use ($msoMap, $itemMap, $now) {
            $headerId = $msoMap[$row->DOCNO] ?? null;
            if ($headerId === null) {
                return null;
            }

            $itemCode = $this->trimOrNull($row->ITEMCODE);

            return [
                'misc_stock_out_id' => $headerId,
                'line_number' => $row->RECNO,
                'item_id' => $itemCode ? ($itemMap[$itemCode] ?? null) : null,
                'item_description' => $this->trimOrNull($row->ITEMDESC),
                'qty' => $row->QTY,
                'uom' => $this->trimOrNull($row->UOM),
                'conversion' => $row->CONV,
                'unit_price' => $row->TOUPRICE,
                'item_price' => $row->TOIPRICE,
                'unit_cost' => $row->TOUCOST,
                'item_cost' => $row->TOICOST,
                'vat' => $row->VAT,
                'order_uom' => $this->trimOrNull($row->ORDUOM),
                'order_conversion' => $row->ORDCONV,
                'net_cost' => $row->NETCOST,
                'unit_net_cost' => $row->UNETCOST,
                'supplier_id' => $this->resolveSupplierId($row->SUPPCODE),
                'supplier_cost' => $row->SUPPCOST,
                'department' => $this->nullIfZero($row->DEPT),
                'classification' => $this->nullIfZero($row->CLASST),
                'category' => $this->nullIfZero($row->CATEGORY),
                'sub_category' => $this->nullIfZero($row->SUBCAT),
                'item_type' => $this->trimOrNull($row->ITEMTYPE),
                'taxable' => (bool) $row->TAXABLE,
                'with_serial' => (bool) $row->WITHSERIAL,
                'with_expiry' => (bool) $row->WITHEXPIRY,
                'serial_no' => $this->trimOrNull($row->SERIALNO),
                'lot_no' => $this->trimOrNull($row->LOTNO),
                'expiry' => $this->legacyDate($row->EXPIRY),
                'tag' => $this->trimOrNull($row->TAG),
                'is_processed' => (bool) $row->PTAG,
                'location' => $this->trimOrNull($row->LOCATION),
                'created_at' => $now,
                'updated_at' => $now,
            ];
        });

        // ─── Stock Adjustments ───

        // TSA1 → stock_adjustments (header only, no items table)
        $this->info('Migrating TSA1 (stock adjustments)...');
        $this->migrateTable('TSA1', StockAdjustment::class, 'DOCNO', 1000, function ($row) use ($now) {
            return [
                'id' => $row->DOCNO,
                'doc_date' => $this->legacyDate($row->SADATE),
                'ref_no' => $this->trimOrNull($row->REFNO),
                'ref_date' => $this->legacyDate($row->REFDATE),
                'doc_amount' => $row->SAAMT,
                'doc_vat' => $row->SAVAT,
                'doc_qty' => $row->SAQTY,
                'location' => $this->trimOrNull($row->LOCATION),
                'doc_status_id' => $this->resolveDocStatusId($row->DOCSTAT),
                'remarks' => $this->trimOrNull($row->REMARKS),
                'posted_by_id' => $this->resolveUserId($row->POSTEDUSER),
                'posted_at' => $this->legacyDateTime($row->POSTEDDATE, $row->POSTEDTIME),
                'printed_by_id' => $this->resolveUserId($row->PRINTEDUSER),
                'printed_at' => $this->legacyDateTime($row->PRINTEDDATE, $row->PRINTEDTIME),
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

        return self::SUCCESS;
    }
}
