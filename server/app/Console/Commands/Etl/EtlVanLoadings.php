<?php

namespace App\Console\Commands\Etl;

use App\Models\Item;
use App\Models\VanLoading;
use App\Models\VanLoadingLine;
use App\Models\VanLoadingReturn;

class EtlVanLoadings extends EtlCommand
{
    protected $signature = 'etl:van-loadings {--fresh}';

    protected $description = 'ETL legacy van loadings (TSIXV1/TSIXV2/TSIXV3)';

    protected function legacyTable(): string
    {
        return 'TSIXV1';
    }

    protected function model(): string
    {
        return VanLoading::class;
    }

    protected function transformRow(object $row): array
    {
        return [];
    }

    public function handle(): int
    {
        // The transforms resolve salesman (header CUSTCODE + line SMANCODE),
        // supplier, and customer-group codes — their maps must be hydrated first
        // or every one of those FKs silently resolves to null. (The retired
        // EtlScanVanInvoices had this bug; this command had never been run, so it
        // was never caught.) DiscountTag/PayStatus use cached idFor(), no load.
        $this->loadUserMap();
        $this->loadSalesmanMap();
        $this->loadSupplierMap();
        $this->loadCustomerGroupMap();

        if ($this->option('fresh')) {
            $this->truncateModels([VanLoadingReturn::class, VanLoadingLine::class, VanLoading::class]);
        }

        $now = now()->toDateTimeString();

        $this->info('Migrating TSIXV1 (van loadings)...');
        $this->migrateTable('TSIXV1', VanLoading::class, 'DOCNO', 1000, function ($row) use ($now) {
            return [
                'id' => $row->DOCNO,
                't6_doc' => $row->T6DOC ?? null,
                'doc_type' => $this->trimOrNull($row->DOCTYPE ?? null),
                // status is NOT NULL (defaults OPEN). ~25 legacy rows carry a
                // blank DOCSTAT — the spec treats those as OPEN (11-van-loading.md:66).
                'status' => $this->trimOrNull($row->DOCSTAT ?? null) ?? 'OPEN',
                'print_status' => $this->trimOrNull($row->PRINTSTAT ?? null),
                'salesman_id' => $this->resolveSalesmanId($row->CUSTCODE ?? null),
                // salesman_name dropped in Phase 2.3 — name lives in salesmen table
                'picker' => $this->trimOrNull($row->PICKER ?? null),
                'volume' => $row->VOLUME ?? null,
                'volume_uom' => $this->trimOrNull($row->UOMVOL ?? null),
                'weight' => $row->WEIGHT ?? null,
                'weight_uom' => $this->trimOrNull($row->UOMWGT ?? null),
                'doc_amount' => $row->DOCAMT ?? null,
                'scan_tag' => $this->normalizeTagBool($row->SCANTAG ?? null),
                'area' => $this->trimOrNull($row->AREA ?? null),
                'route' => $this->nullIfZero($row->ROUTE ?? null),
                'salesman_route_code' => $this->trimOrNull($row->SMANCODE ?? null),
                'salesman_route_name' => $this->trimOrNull($row->SALESMAN ?? null),
                'os_date' => $this->legacyDate($row->OSDATE ?? null),
                'delivery_date' => $this->legacyDate($row->DELDATE ?? null),
                'si_no' => $this->nullIfZero($row->SINO ?? null),
                'si_date' => $this->legacyDate($row->SIDATE ?? null),
                'ref_no' => $this->trimOrNull($row->REFNO ?? null),
                'ref_date' => $this->legacyDate($row->REFDATE ?? null),
                'location' => $this->trimOrNull($row->LOCATION ?? null),
                'customer_group_id' => $this->resolveCustomerGroupId($row->CUSTGRP ?? null),
                'vehicle' => $this->trimOrNull($row->VEHICLE ?? null),
                'vehicle_desc' => $this->trimOrNull($row->VEHIDESC ?? null),
                'terms' => $row->TERMS ?? null,
                'due_date' => $this->legacyDate($row->DUEDATE ?? null),
                'remarks' => $this->trimOrNull($row->REMARKS ?? null),
                'gross_amount' => $row->GROSSAMT ?? null,
                'discount_code' => $this->nullIfZero($row->DISCCODE ?? null),
                'pdisc_1' => $row->PDISC1 ?? null,
                'pdisc_2' => $row->PDISC2 ?? null,
                'pdisc_3' => $row->PDISC3 ?? null,
                'pdisc_4' => $row->PDISC4 ?? null,
                'pdisc_5' => $row->PDISC5 ?? null,
                'additional_disc' => $row->ADISC ?? null,
                'item_amount' => $row->ITEMAMT ?? null,
                'loaded_qty' => $row->VSQTY ?? null,
                'loaded_value' => $row->VSPRICE ?? null,
                'loaded_cost' => $row->VSCOST ?? null,
                'sold_qty' => $row->QTY ?? null,
                'sold_value' => $row->AMOUNT ?? null,
                'pay_amount' => $row->PAYAMT ?? null,
                'balance' => $row->BALANCE ?? null,
                'return_amount' => $row->RETAMT ?? null,
                'return_cost' => $row->RETCOST ?? null,
                'discount_amount' => $row->DISCAMT ?? null,
                'item_disc_amount' => $row->IDISCAMT ?? null,
                'pay_status_id' => $this->resolvePayStatusId($row->PAYSTAT ?? null),
                'pay_type' => $this->trimOrNull($row->PAYTYPE ?? null),
                'invoicing' => EtlPicklists::mapInvoicing($row->SITYPE ?? null),
                'posted_by_id' => $this->resolveUserId($row->POSTEDUSER ?? null),
                'posted_at' => $this->legacyDateTime($row->POSTEDDATE ?? null, $row->POSTEDTIME ?? null),
                'printed_by_id' => $this->resolveUserId($row->PRINTEDUSER ?? null),
                'printed_at' => $this->legacyDateTime($row->PRINTEDDATE ?? null, $row->PRINTEDTIME ?? null),
                'created_by' => $this->resolveUserId($row->CREATEDUSER ?? null),
                'updated_by' => $this->resolveUserId($row->UPDATEDUSER ?? null),
                'deleted_at' => $this->nullIfZero($row->CANCELLEDDATE ?? null)
                    ? $this->legacyDateTime($row->CANCELLEDDATE, $row->CANCELLEDTIME ?? null)
                    : null,
                'cancelled_reason' => $this->trimOrNull($row->CANCELLEDREASON ?? null),
                'created_at' => $this->legacyDateTime($row->CREATEDDATE ?? null, $row->CREATEDTIME ?? null) ?? $now,
                'updated_at' => $this->legacyDateTime($row->UPDATEDDATE ?? null, $row->UPDATEDTIME ?? null) ?? $now,
            ];
        });

        $headerMap = $this->buildMap(VanLoading::class, 'id', 'id');
        $itemMap = $this->buildMap(Item::class, 'id', 'code', fn ($q) => $q->whereNotNull('code'));

        // TSIXV2 → van_loading_lines
        $this->info('Migrating TSIXV2 (van loading lines)...');
        $this->migrateTable('TSIXV2', VanLoadingLine::class, ['DOCNO', 'RECNO'], 1000, function ($row) use ($headerMap, $itemMap, $now) {
            $headerId = $headerMap[$row->DOCNO] ?? null;
            if ($headerId === null) {
                return null;
            }

            $itemCode = $this->trimOrNull($row->ITEMCODE ?? null);

            return [
                'van_loading_id' => $headerId,
                'doc_type' => $this->trimOrNull($row->DOCTYPE ?? null),
                'salesman_id' => $this->resolveSalesmanId($row->SMANCODE ?? null),
                'list_tag' => $this->trimOrNull($row->LISTTAG ?? null),
                'tag' => $this->trimOrNull($row->TAG ?? null),
                'line_number' => $row->RECNO,
                'item_id' => $itemCode ? ($itemMap[$itemCode] ?? null) : null,
                'item_description' => $this->trimOrNull($row->ITEMDESC ?? null),
                'qty' => $row->QTY ?? null,
                'scanned_qty' => $row->SCANNEDQTY ?? null,
                'uom' => $this->trimOrNull($row->UOM ?? null),
                'conversion' => $row->CONV ?? null,
                'price' => $row->PRICE ?? null,
                'amount' => $row->AMOUNT ?? null,
                'gross' => $row->GROSS ?? null,
                'van_unit_price' => $row->VSUPRICE ?? null,
                'van_invoice_price' => $row->VSIPRICE ?? null,
                'van_unit_cost' => $row->VSUCOST ?? null,
                'van_invoice_cost' => $row->VSICOST ?? null,
                'vat' => $row->VAT ?? null,
                'ord_uom' => $this->trimOrNull($row->ORDUOM ?? null),
                'ord_conv' => $row->ORDCONV ?? null,
                'net_cost' => $row->NETCOST ?? null,
                'unit_net_cost' => $row->UNETCOST ?? null,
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
                'location' => $this->trimOrNull($row->LOCATION ?? null),
                'stat' => $this->trimOrNull($row->STAT ?? null),
                'disc_code' => $row->DISCCODE ?? null,
                'disc_1' => $row->DISC1 ?? null,
                'disc_2' => $row->DISC2 ?? null,
                'disc_3' => $row->DISC3 ?? null,
                'disc_4' => $row->DISC4 ?? null,
                'disc_5' => $row->DISC5 ?? null,
                'disc_amount' => $row->DISCA ?? null,
                'discount_tag_id' => $this->resolveDiscountTagId($this->trimOrNull($row->DISCTAG ?? null)),
                'disc_str' => $this->trimOrNull($row->DISCSTR ?? null),
                'created_at' => $now,
                'updated_at' => $now,
            ];
        });

        // TSIXV3 → van_loading_returns
        $this->info('Migrating TSIXV3 (van loading returns)...');
        $this->migrateTable('TSIXV3', VanLoadingReturn::class, ['DOCNO', 'RECNO'], 1000, function ($row) use ($headerMap, $itemMap, $now) {
            $headerId = $headerMap[$row->DOCNO] ?? null;
            if ($headerId === null) {
                return null;
            }

            $itemCode = $this->trimOrNull($row->ITEMCODE ?? null);

            return [
                'van_loading_id' => $headerId,
                'doc_type' => $this->trimOrNull($row->DOCTYPE ?? null),
                'salesman_id' => $this->resolveSalesmanId($row->SMANCODE ?? null),
                'list_tag' => $this->trimOrNull($row->LISTTAG ?? null),
                'tag' => $this->trimOrNull($row->TAG ?? null),
                'line_number' => $row->RECNO,
                'item_id' => $itemCode ? ($itemMap[$itemCode] ?? null) : null,
                'item_description' => $this->trimOrNull($row->ITEMDESC ?? null),
                'out_qty' => $row->OUTQTY ?? null,
                'out_uom' => $this->trimOrNull($row->OUTUOM ?? null),
                'out_conv' => $row->OUTCONV ?? null,
                'out_price' => $row->OUTPRICE ?? null,
                'out_amount' => $row->OUTAMOUNT ?? null,
                'in_qty' => $row->INQTY ?? null,
                'in_uom' => $this->trimOrNull($row->INUOM ?? null),
                'in_conv' => $row->INCONV ?? null,
                'in_price' => $row->INPRICE ?? null,
                'in_amount' => $row->INAMOUNT ?? null,
                'gross' => $row->GROSS ?? null,
                'vat' => $row->VAT ?? null,
                'net_cost' => $row->NETCOST ?? null,
                'unit_net_cost' => $row->UNETCOST ?? null,
                'location' => $this->trimOrNull($row->LOCATION ?? null),
                'stat' => $this->trimOrNull($row->STAT ?? null),
                'disc_code' => $row->DISCCODE ?? null,
                'disc_1' => $row->DISC1 ?? null,
                'disc_2' => $row->DISC2 ?? null,
                'disc_3' => $row->DISC3 ?? null,
                'disc_4' => $row->DISC4 ?? null,
                'disc_5' => $row->DISC5 ?? null,
                'disc_amount' => $row->DISCA ?? null,
                'discount_tag_id' => $this->resolveDiscountTagId($this->trimOrNull($row->DISCTAG ?? null)),
                'disc_str' => $this->trimOrNull($row->DISCSTR ?? null),
                'created_at' => $now,
                'updated_at' => $now,
            ];
        });

        return self::SUCCESS;
    }
}
