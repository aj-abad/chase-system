<?php

namespace App\Console\Commands\Etl;

use App\Models\Customer;
use App\Models\Item;
use App\Models\OrderSlip;
use App\Models\Picklist;
use App\Models\PicklistLine;
use App\Models\PicklistScanItem;
use Illuminate\Support\Facades\DB;

class EtlPicklists extends EtlCommand
{
    protected $signature = 'etl:picklists {--fresh}';

    protected $description = 'ETL legacy picklists (TSIX1 → picklists, TSIX3 → picklist_lines, TSIX2OS → picklist_scan_items)';

    protected function legacyTable(): string
    {
        return 'TSIX1';
    }

    protected function model(): string
    {
        return Picklist::class;
    }

    protected function transformRow(object $row): array
    {
        return [];
    }

    public function handle(): int
    {
        ini_set('memory_limit', '4G');

        $this->loadUserMap();
        $this->loadSalesmanMap();
        $this->loadCustomerGroupMap();

        $customerMap = $this->buildMap(Customer::class, 'id', 'code', fn ($q) => $q->whereNotNull('code'));
        $itemMap = $this->buildMap(Item::class, 'id', 'code', fn ($q) => $q->whereNotNull('code'));
        $osMap = $this->buildMap(OrderSlip::class, 'id', 'id', fn ($q) => $q->whereNotNull('id'));
        $siTypeByT6Doc = $this->buildSiTypeByT6DocMap();

        if ($this->option('fresh')) {
            $this->truncateModels([PicklistScanItem::class, PicklistLine::class, Picklist::class]);
        }

        $now = now()->toDateTimeString();

        // ── Phase 1: TSIX1 → picklists (headers) ──

        $this->info('Migrating TSIX1 → picklists...');
        $this->migrateTable('TSIX1', Picklist::class, 'DOCNO', 10000, function ($row) use ($customerMap, $siTypeByT6Doc, $now) {
            // TSIXTYPE='V' is the scan module's van sales, not a picklist — it
            // belongs to the van module (docs/order-to-cash/11-van-loading.md:47-52).
            // Structurally it is nothing like a picklist: zero TSIX3 order-slip
            // links and zero TSIX2OS scan items, but 47,690 TSIX2 invoice lines,
            // a salesman in CUSTCODE and real money on the header. Mirrors the
            // skip EtlScanInvoices already does. type='B' IS a picklist and stays.
            if ($this->trimOrNull($row->TSIXTYPE ?? null) === 'V') {
                return null;
            }

            $custCode = $this->legacyCustomerCode($row->CUSTCODE ?? null);
            $custCode = $custCode !== null ? rtrim($custCode, ',') : null;

            return [
                'id' => $row->DOCNO,
                'picklist_date' => $this->legacyDate($row->SIDATE ?? null),
                'delivery_date' => $this->legacyDate($row->DELDATE ?? null),
                // Legacy only ever produces delivery picklists now that V is
                // skipped; counter_sale stays a valid app-created type.
                'picklist_type' => 'delivery',
                'invoicing' => self::mapInvoicing($siTypeByT6Doc[$row->DOCNO] ?? null),
                'customer_id' => $custCode ? ($customerMap[$custCode] ?? null) : null,
                'route_label' => $this->trimOrNull($row->COMPANY ?? null),
                'customer_group_id' => $this->resolveCustomerGroupId($row->CUSTGRP ?? null),
                'salesman_id' => $this->resolveSalesmanId($row->SMANCODE ?? null),
                'vehicle' => $this->trimOrNull($row->VEHICLE ?? null),
                'vehicle_description' => $this->trimOrNull($row->VEHIDESC ?? null),
                'picker' => $this->trimOrNull($row->PICKER ?? null),
                'terms' => $row->TERMS ?? null,
                'due_date' => $this->legacyDate($row->DUEDATE ?? null),
                'gross_amount' => $row->GROSSAMT ?? null,
                'discount_code' => $this->nullIfZero($row->DISCCODE ?? null),
                'percent_discount_1' => $row->PDISC1 ?? null,
                'percent_discount_2' => $row->PDISC2 ?? null,
                'percent_discount_3' => $row->PDISC3 ?? null,
                'percent_discount_4' => $row->PDISC4 ?? null,
                'percent_discount_5' => $row->PDISC5 ?? null,
                'additional_discount' => $row->ADISC ?? null,
                'item_amount' => $row->ITEMAMT ?? null,
                'si_amount' => $row->SIAMT ?? null,
                'si_vat' => $row->SIVAT ?? null,
                'si_qty' => $row->SIQTY ?? null,
                'si_cost' => $row->SICOST ?? null,
                'pay_amount' => $row->PAYAMT ?? null,
                'balance' => $row->BALANCE ?? null,
                'return_amount' => $row->RETAMT ?? null,
                'deposit_amount' => $row->DEPAMT ?? null,
                'return_cost' => $row->RETCOST ?? null,
                'discount_amount' => $row->DISCAMT ?? null,
                'item_discount_amount' => $row->IDISCAMT ?? null,
                'doc_status_id' => $this->resolveDocStatusId($row->DOCSTAT ?? null),
                'pay_status_id' => $this->resolvePayStatusId($row->PAYSTAT ?? null),
                'pay_type' => $this->trimOrNull($row->PAYTYPE ?? null),
                'volume' => $row->VOLUME ?? null,
                'volume_uom' => $this->trimOrNull($row->UOMVOL ?? null),
                'weight' => $row->WEIGHT ?? null,
                'weight_uom' => $this->trimOrNull($row->UOMWGT ?? null),
                'remarks' => $this->trimOrNull($row->REMARKS ?? null),
                'scan_tag' => $this->normalizeTagBool($row->SCANTAG ?? null),
                'created_by' => $this->resolveUserId($row->CREATEDUSER ?? null),
                'posted_at' => $this->legacyDateTime($row->POSTEDDATE ?? null, $row->POSTEDTIME ?? null),
                'posted_by_id' => $this->resolveUserId($row->POSTEDUSER ?? null),
                'printed_at' => $this->legacyDateTime($row->PRINTEDDATE ?? null, $row->PRINTEDTIME ?? null),
                'printed_by_id' => $this->resolveUserId($row->PRINTEDUSER ?? null),
                'cancelled_reason' => $this->trimOrNull($row->CANREASON ?? null),
                'created_at' => $this->legacyDateTime($row->CREATEDDATE ?? null, $row->CREATEDTIME ?? null) ?? $now,
                'updated_at' => $this->legacyDateTime($row->UPDATEDDATE ?? null, $row->UPDATEDTIME ?? null) ?? $now,
            ];
        });

        // Build picklist map: id → id
        $picklistMap = $this->buildMap(Picklist::class, 'id', 'id', fn ($q) => $q->whereNotNull('id'));

        // ── Phase 2: TSIX3LIVE → picklist_lines (OS links) ──

        $this->info('Migrating TSIX3 → picklist_lines...');
        $this->migrateTable('TSIX3', PicklistLine::class, 'DOCNO', 10000, function ($row) use ($picklistMap, $osMap, $now) {
            $t6doc = $row->T6DOC ?? null;
            $picklistId = $t6doc ? ($picklistMap[$t6doc] ?? null) : null;

            if (! $picklistId) {
                return null; // Skip orphaned lines
            }

            $docNo = $row->DOCNO ?? null;
            $orderSlipId = $docNo ? ($osMap[$docNo] ?? null) : null;

            return [
                'picklist_id' => $picklistId,
                'order_slip_id' => $orderSlipId, // nullable FK — null if unmapped
                'customer_code' => $this->legacyCustomerCode($row->CUSTCODE ?? null),
                'company' => $this->trimOrNull($row->COMPANY ?? null),
                'invoicing' => self::mapInvoicing($this->nullIfZero($row->SITYPE ?? null)),
                'doc_amount' => $row->DOCAMT ?? null,
                'volume' => $row->VOLUME ?? null,
                'volume_uom' => $this->trimOrNull($row->UOMVOL ?? null),
                'weight' => $row->WEIGHT ?? null,
                'weight_uom' => $this->trimOrNull($row->UOMWGT ?? null),
                'area' => $this->trimOrNull($row->AREA ?? null),
                'salesman_id' => $this->resolveSalesmanId($row->SMANCODE ?? null),
                // salesman_name dropped in Phase 2.3 — name lives in salesmen table
                'tag' => $this->trimOrNull($row->TAG ?? null),
                'is_processed' => ! empty($this->trimOrNull($row->STAT ?? null)),
                'created_at' => $now,
                'updated_at' => $now,
            ];
        });

        // ── Phase 3: TSIX2OS → picklist_scan_items ──

        $this->info('Migrating TSIX2OS → picklist_scan_items...');
        try {
            $this->migrateTable('TSIX2OS', PicklistScanItem::class, ['T6DOC', 'RECNO'], 10000, function ($row) use ($picklistMap, $itemMap, $now) {
                $t6doc = $row->T6DOC ?? null;
                $picklistId = $t6doc ? ($picklistMap[$t6doc] ?? null) : null;

                if (! $picklistId) {
                    return null; // Skip orphaned scan items
                }

                $itemCode = $this->trimOrNull($row->ITEMCODE ?? null);

                return [
                    'picklist_id' => $picklistId,
                    'item_id' => $itemCode ? ($itemMap[$itemCode] ?? null) : null,
                    'item_description' => $this->trimOrNull($row->ITEMDESC ?? null),
                    'ordered_qty' => $row->QTY ?? 0,
                    'scanned_qty' => $row->SCANNEDQTY ?? 0,
                    'uom' => $this->trimOrNull($row->UOM ?? null),
                    'conversion' => $row->CONV ?? null,
                    'location' => $this->trimOrNull($row->LOCATION ?? null),
                    'price' => null, // TSIX2OS doesn't store price
                    'amount' => null,
                    'discount_code' => $this->nullIfZero($row->DISCCODE ?? null),
                    'discount_1' => $row->DISC1 ?? null,
                    'discount_2' => $row->DISC2 ?? null,
                    'discount_3' => $row->DISC3 ?? null,
                    'discount_4' => $row->DISC4 ?? null,
                    'discount_5' => $row->DISC5 ?? null,
                    'discount_additional' => $row->DISCA ?? null,
                    'salesman_id' => $this->resolveSalesmanId($row->SMANCODE ?? null),
                    'sort_order' => $row->RECNO ?? null,
                    'tag' => $this->trimOrNull($row->LISTTAG ?? null),
                    'is_processed' => ! empty($this->trimOrNull($row->STAT ?? null)),
                    'created_at' => $now,
                    'updated_at' => $now,
                ];
            });
        } catch (\Throwable $e) {
            $this->warn('TSIX2OS migration encountered an error: '.$e->getMessage());
            $this->info('Migrated '.PicklistScanItem::count().' scan items before error.');
        }

        return self::SUCCESS;
    }

    /**
     * Map legacy SITYPE numeric code (1 = MERGE, 2 = PER_OS) onto the
     * invoicing_kind enum string used by the new schema.
     */
    public static function mapInvoicing(mixed $sitype): ?string
    {
        return match ((int) $sitype) {
            1 => 'merged',
            2 => 'per_order',
            default => null,
        };
    }

    /**
     * Build T6DOC → first non-zero SITYPE map from TSIX3.
     *
     * Mirrors the legacy "first line's SITYPE wins" rule used to denormalize
     * SITYPE onto the picklist header. Single SQL Server query using
     * ROW_NUMBER() to pick the lowest-DOCNO row per T6DOC, returning at most
     * one row per picklist. (TSIX3 has no RECNO; DOCNO is the per-line key.)
     */
    protected function buildSiTypeByT6DocMap(): array
    {
        $sql = <<<'SQL'
            SELECT T6DOC, SITYPE FROM (
                SELECT T6DOC, SITYPE,
                       ROW_NUMBER() OVER (PARTITION BY T6DOC ORDER BY DOCNO) AS rn
                FROM TSIX3
                WHERE SITYPE IS NOT NULL AND SITYPE <> 0
            ) t WHERE rn = 1
        SQL;

        $rows = DB::connection($this->legacyConnection)->select($sql);

        $map = [];
        foreach ($rows as $row) {
            $map[$row->T6DOC] = (int) $row->SITYPE;
        }

        return $map;
    }
}
