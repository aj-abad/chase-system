<?php

namespace App\Console\Commands\Etl;

use App\Models\Item;
use App\Models\PurchaseOrder;
use App\Models\PurchaseOrderItem;

class EtlPurchaseOrders extends EtlCommand
{
    protected $signature = 'etl:purchase-orders {--fresh}';

    protected $description = 'ETL legacy purchase orders (TPO1/TPO2)';

    protected function legacyTable(): string
    {
        return 'TPO1';
    }

    protected function model(): string
    {
        return PurchaseOrder::class;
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
                PurchaseOrderItem::class,
                PurchaseOrder::class,
            ]);
        }

        $now = now()->toDateTimeString();

        // TPO1 → purchase_orders
        $this->info('Migrating TPO1 (purchase orders)...');
        $this->migrateTable('TPO1', PurchaseOrder::class, 'DOCNO', 1000, function ($row) use ($now) {
            $suppCode = $this->trimOrNull($row->SUPPCODE);

            return [
                'id' => $row->DOCNO,
                'doc_date' => $this->legacyDate($row->PODATE),
                'ref_no' => $this->trimOrNull($row->REFNO),
                'ref_date' => $this->legacyDate($row->REFDATE),
                'location' => $this->trimOrNull($row->LOCATION),
                'branch_id' => $this->resolveBranchId($row->BRANCHCODE),
                'doc_status_id' => $this->resolveDocStatusId($row->DOCSTAT),
                'payment_terms' => $this->trimOrNull($row->PAYTERM),
                'pay_status_id' => $this->resolvePayStatusId($row->PAYSTAT),
                'remarks' => $this->trimOrNull($row->REMARKS),
                'supplier_id' => $this->resolveSupplierId($suppCode),
                'delivery_date' => $this->legacyDate($row->DELIVERDATE),
                'cancel_date' => $this->legacyDate($row->CANCELDATE),
                'terms' => $row->TERMS,
                'po_amount' => $row->POAMT,
                'po_vat' => $row->POVAT,
                'po_qty' => $row->POQTY,
                'rr_no' => $this->nullIfZero($row->RRNO),
                'rr_date' => $this->legacyDate($row->RRDATE),
                'rr_amount' => $row->RRAMT,
                'rr_qty' => $row->RRQTY,
                'item_amount' => $row->ITEMAMT,
                'item_add_amount' => $row->IADDAMT,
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

        $headerMap = $this->buildMap(PurchaseOrder::class, 'id', 'id');

        // TPO2 → purchase_order_items
        $this->info('Migrating TPO2 (purchase order items)...');
        $this->migrateTable('TPO2', PurchaseOrderItem::class, ['DOCNO', 'RECNO'], 1000, function ($row) use ($headerMap, $itemMap, $now) {
            $headerId = $headerMap[$row->DOCNO] ?? null;
            if ($headerId === null) {
                return null;
            }

            $itemCode = $this->trimOrNull($row->ITEMCODE);

            return [
                'purchase_order_id' => $headerId,
                'line_number' => $row->RECNO,
                'item_id' => $itemCode ? ($itemMap[$itemCode] ?? null) : null,
                'item_description' => $this->trimOrNull($row->ITEMDESC),
                'qty' => $row->QTY,
                'uom' => $this->trimOrNull($row->UOM),
                'conversion' => $row->CONV,
                'po_unit_cost' => $row->POUCOST,
                'po_item_cost' => $row->POICOST,
                'add_amount' => $row->ADDAMT,
                'vat' => $row->VAT,
                'order_uom' => $this->trimOrNull($row->ORDUOM),
                'order_conversion' => $row->ORDCONV,
                'net_cost' => $row->NETCOST,
                'unit_net_cost' => $row->UNETCOST,
                'rr_qty' => $row->RRQTY,
                'special_order' => $row->SORDER,
                'stocks' => $row->STOCKS,
                'stocks_stockroom' => $row->STOCKSR,
                'stocks_selling_area' => $row->STOCKSA,
                'stocks_bin' => $row->STOCKBIN,
                'supplier_id' => $this->resolveSupplierId($row->SUPPCODE),
                'supplier_cost' => $row->SUPPCOST,
                'unit_supplier_cost' => $row->USUPPCOST,
                'department' => $this->nullIfZero($row->DEPT),
                'classification' => $this->nullIfZero($row->CLASST),
                'category' => $this->nullIfZero($row->CATEGORY),
                'sub_category' => $this->nullIfZero($row->SUBCAT),
                'item_type' => $this->trimOrNull($row->ITEMTYPE),
                'taxable' => (bool) $row->TAXABLE,
                'with_serial' => (bool) $row->WITHSERIAL,
                'with_expiry' => (bool) $row->WITHEXPIRY,
                'tag' => $this->trimOrNull($row->TAG),
                'is_processed' => (bool) $row->PTAG,
                'created_at' => $now,
                'updated_at' => $now,
            ];
        });

        return self::SUCCESS;
    }
}
