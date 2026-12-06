<?php

namespace App\Console\Commands\Etl;

use App\Models\Customer;
use App\Models\Item;
use App\Models\OrderSlip;
use App\Models\OrderSlipItem;
use Illuminate\Support\Facades\DB;

class EtlOrderSlips extends EtlCommand
{
    protected $signature = 'etl:order-slips {--fresh}';

    protected $description = 'ETL legacy order slips (TOS1/TOS2)';

    protected function legacyTable(): string
    {
        return 'TOS1';
    }

    protected function model(): string
    {
        return OrderSlip::class;
    }

    protected function transformRow(object $row): array
    {
        return [];
    }

    public function handle(): int
    {
        $this->loadUserMap();
        $this->loadSalesmanMap();
        $this->loadSupplierMap();
        $this->loadCustomerGroupMap();

        $customerMap = $this->buildMap(Customer::class, 'id', 'code', fn ($q) => $q->whereNotNull('code'));

        if ($this->option('fresh')) {
            $this->truncateModels([OrderSlipItem::class, OrderSlip::class]);
        }

        $now = now()->toDateTimeString();

        $this->info('Migrating TOS1 (order slips)...');
        $this->migrateTable('TOS1', OrderSlip::class, 'DOCNO', 10000, function ($row) use ($customerMap, $now) {
            $custCode = $this->legacyCustomerCode($row->CUSTCODE);
            $custCode = $custCode !== null ? rtrim($custCode, ',') : null;

            $customerId = $custCode ? ($customerMap[$custCode] ?? null) : null;
            // Legacy CUSTCODE has both 'C8076' and bare numeric '8076' formats.
            // Fall back to the C-prefixed lookup when the bare form misses.
            if ($customerId === null && $custCode !== null && preg_match('/^[0-9]+$/', $custCode)) {
                $customerId = $customerMap['C'.$custCode] ?? null;
            }

            return [
                'id' => $row->DOCNO,
                'os_date' => $this->legacyDate($row->OSDATE),
                'delivery_date' => $this->legacyDate($row->DELDATE),
                'ref_no' => $this->trimOrNull($row->REFNO),
                'ref_date' => $this->legacyDate($row->REFDATE),
                'location' => $this->trimOrNull($row->LOCATION),
                'customer_id' => $customerId,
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
                'item_amount' => $row->ITEMAMT,
                'os_amount' => $row->OSAMT,
                'os_vat' => $row->OSVAT,
                'os_qty' => $row->OSQTY,
                'os_cost' => $row->OSCOST,
                'pay_amount' => $row->PAYAMT,
                'balance' => $row->BALANCE,
                'return_amount' => $row->RETAMT,
                'return_cost' => $row->RETCOST,
                'item_discount_amount' => $row->IDISCAMT,
                'doc_status_id' => $this->resolveDocStatusId($row->DOCSTAT),
                'pay_status_id' => $this->resolvePayStatusId($row->PAYSTAT),
                'pay_type' => $this->trimOrNull($row->PAYTYPE),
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

        $headerMap = $this->buildMap(OrderSlip::class, 'id', 'id');
        $itemMap = $this->buildMap(Item::class, 'id', 'code', fn ($q) => $q->whereNotNull('code'));

        $this->info('Migrating TOS2 (order slip items)...');
        $this->migrateTable('TOS2', OrderSlipItem::class, ['DOCNO', 'RECNO'], 10000, function ($row) use ($headerMap, $itemMap, $now) {
            $headerId = $headerMap[$row->DOCNO] ?? null;
            if ($headerId === null) {
                return null;
            }

            $itemCode = $this->trimOrNull($row->ITEMCODE);

            return [
                'order_slip_id' => $headerId,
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
                'tag' => $this->trimOrNull($row->TAG),
                'is_processed' => (bool) ($row->PTAG ?? false),
                'created_at' => $now,
                'updated_at' => $now,
            ];
        });

        $this->recomputeHeaderAmounts();

        return self::SUCCESS;
    }

    /**
     * Recompute header amounts from the loaded line items.
     *
     * Legacy TOS1.OSAMT is 0 on many rows despite populated line items, so the
     * copied os_amount is unreliable. Order slips carry no header-level discount
     * (those live on SI/CM/DM/picklist/WRR only), so the header totals collapse to
     * simple aggregates of the lines — mirroring SalesCalculationService::calculateHeaderTotals
     * with all header discounts = 0:
     *
     *   gross_amount = SUM(line.amount)        (pre line-discount)
     *   item_amount  = SUM(line.gross)         (post line-discount)
     *   os_amount    = item_amount             (no header discount → final == item)
     *   os_vat       = item_amount - item_amount / 1.12   (12% VAT-inclusive)
     *
     * Set-based UPDATE for ETL throughput. Headers with no line items are left
     * untouched (the subquery only yields rows that have items). Runs on all rows
     * including soft-deleted/cancelled, so their displayed totals are correct too.
     */
    protected function recomputeHeaderAmounts(): void
    {
        $this->info('Recomputing order slip header amounts from line items...');

        $affected = DB::update(<<<'SQL'
            UPDATE order_slips os SET
                gross_amount = t.gross_amount,
                item_amount  = t.item_amount,
                os_amount    = t.item_amount,
                os_vat       = round(t.item_amount - (t.item_amount / 1.12), 2)
            FROM (
                SELECT order_slip_id,
                       round(sum(coalesce(amount, 0)), 2) AS gross_amount,
                       round(sum(coalesce(gross, 0)), 2)  AS item_amount
                FROM order_slip_items
                GROUP BY order_slip_id
            ) t
            WHERE os.id = t.order_slip_id
        SQL);

        $this->info("Recomputed amounts for {$affected} order slip(s).");
    }
}
