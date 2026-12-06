<?php

namespace App\Console\Commands\Etl;

use App\Models\Item;
use App\Models\PhysicalInventory;
use App\Models\PhysicalInventoryItem;

class EtlPhysicalInventories extends EtlCommand
{
    protected $signature = 'etl:physical-inventories {--fresh}';

    protected $description = 'ETL legacy physical inventories (TPI1/TPI2)';

    protected function legacyTable(): string
    {
        return 'TPI1';
    }

    protected function model(): string
    {
        return PhysicalInventory::class;
    }

    protected function transformRow(object $row): array
    {
        return [];
    }

    public function handle(): int
    {
        $this->loadUserMap();

        $itemMap = $this->buildMap(Item::class, 'id', 'code', fn ($q) => $q->whereNotNull('code'));

        if ($this->option('fresh')) {
            $this->truncateModels([
                PhysicalInventoryItem::class,
                PhysicalInventory::class,
            ]);
        }

        $now = now()->toDateTimeString();

        // TPI1 → physical_inventories
        $this->info('Migrating TPI1 (physical inventories)...');
        $this->migrateTable('TPI1', PhysicalInventory::class, 'DOCNO', 1000, function ($row) use ($now) {
            return [
                'id' => $row->DOCNO,
                'doc_date' => $this->legacyDate($row->PIDATE),
                'supplier_id' => $this->resolveSupplierId($row->SCODE),
                // supplier_name dropped in Phase 2.2 — name lives in suppliers table
                'department' => $this->nullIfZero($row->DEPT),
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

        $headerMap = $this->buildMap(PhysicalInventory::class, 'id', 'id');

        // TPI2 → physical_inventory_items
        $this->info('Migrating TPI2 (physical inventory items)...');
        $this->migrateTable('TPI2', PhysicalInventoryItem::class, ['DOCNO', 'RECNO'], 1000, function ($row) use ($headerMap, $itemMap, $now) {
            $headerId = $headerMap[$row->DOCNO] ?? null;
            if ($headerId === null) {
                return null;
            }

            $itemCode = $this->trimOrNull($row->ITEMCODE);

            return [
                'physical_inventory_id' => $headerId,
                'line_number' => $row->RECNO,
                'item_id' => $itemCode ? ($itemMap[$itemCode] ?? null) : null,
                'item_description' => $this->trimOrNull($row->ITEMDESC),
                'qty' => $row->QTYW,
                'uom' => $this->trimOrNull($row->UOMW),
                'conversion' => $row->CONVW,
                'warehouse_uom' => $this->trimOrNull($row->UOMW),
                'warehouse_conversion' => $row->CONVW,
                'system_qty' => $row->QTYW,
                'counted_qty' => $row->QTYL,
                'count_uom' => $this->trimOrNull($row->UOML),
                'count_conversion' => $row->CONVL,
                'variance' => $row->FCOUNT,
                'final_count' => $row->FCOUNT,
                'unit_cost' => $row->UNITCOST,
                'unit_price' => $row->UNITPRICE,
                'supplier_id' => $this->resolveSupplierId($row->SUPPCODE),
                'department' => $this->nullIfZero($row->DEPT),
                'classification' => $this->nullIfZero($row->CLASST),
                'category' => $this->nullIfZero($row->CATEGORY),
                'sub_category' => $this->nullIfZero($row->SUBCAT),
                'item_type' => $this->trimOrNull($row->ITEMTYPE),
                'taxable' => (bool) $row->TAXABLE,
                'tag' => $this->trimOrNull($row->TAG),
                'is_processed' => (bool) $row->PTAG,
                'created_at' => $now,
                'updated_at' => $now,
            ];
        });

        return self::SUCCESS;
    }
}
