<?php

namespace App\Console\Commands\Etl;

use App\Models\Customer;
use App\Models\ScanInvoicePendingItem;

class EtlScanInvoicePendingItems extends EtlCommand
{
    protected $signature = 'etl:scan-invoice-pending-items {--fresh}';

    protected $description = 'ETL legacy scan invoice pending items (TSIX3LIVE)';

    protected function legacyTable(): string
    {
        return 'TSIX3LIVE';
    }

    protected function model(): string
    {
        return ScanInvoicePendingItem::class;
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
            $this->truncateModels([ScanInvoicePendingItem::class]);
        }

        $now = now()->toDateTimeString();

        $this->info('Migrating TSIX3LIVE (scan invoice pending items)...');
        $this->migrateTable('TSIX3LIVE', ScanInvoicePendingItem::class, 'DOCNO', 1000, function ($row) use ($customerMap, $now) {
            $custCode = $this->legacyCustomerCode($row->CUSTCODE ?? null);
            $custCode = $custCode !== null ? rtrim($custCode, ',') : null;

            return [
                'legacy_doc_no' => $row->DOCNO,
                't6_doc' => $row->T6DOC ?? null,
                'doc_type' => $this->trimOrNull($row->DOCTYPE ?? null),
                'doc_no' => $row->DOCNO,
                'customer_id' => $custCode ? ($customerMap[$custCode] ?? null) : null,
                'company' => $this->trimOrNull($row->COMPANY ?? null),
                'volume' => $row->VOLUME ?? null,
                'uom_volume' => $this->trimOrNull($row->UOMVOL ?? null),
                'weight' => $row->WEIGHT ?? null,
                'uom_weight' => $this->trimOrNull($row->UOMWGT ?? null),
                'doc_amount' => $row->DOCAMT ?? null,
                'scan_tag' => $this->normalizeTagBool($row->SCANTAG ?? null),
                'tag' => $this->trimOrNull($row->TAG ?? null),
                'area' => $this->trimOrNull($row->AREA ?? null),
                'route' => $this->nullIfZero($row->ROUTE ?? null),
                'salesman_id' => $this->resolveSalesmanId($row->SMANCODE ?? null),
                // salesman (name) dropped in Phase 2.3 — name lives in salesmen table
                'stat' => $this->trimOrNull($row->STAT ?? null),
                'os_date' => $this->legacyDate($row->OSDATE ?? null),
                'del_date' => $this->legacyDate($row->DELDATE ?? null),
                'si_number' => $this->nullIfZero($row->SINO ?? null),
                'si_date' => $this->legacyDate($row->SIDATE ?? null),
                'ref_no' => $this->trimOrNull($row->REFNO ?? null),
                'ref_date' => $this->legacyDate($row->REFDATE ?? null),
                'location' => $this->trimOrNull($row->LOCATION ?? null),
                'customer_group_id' => $this->resolveCustomerGroupId($row->CUSTGRP ?? null),
                'vehicle' => $this->trimOrNull($row->VEHICLE ?? null),
                'vehicle_description' => $this->trimOrNull($row->VEHIDESC ?? null),
                'terms' => $this->trimOrNull($row->TERMS ?? null),
                'due_date' => $this->legacyDate($row->DUEDATE ?? null),
                'remarks' => $this->trimOrNull($row->REMARKS ?? null),
                'gross_amount' => $row->GROSSAMT ?? null,
                'disc_code' => $this->nullIfZero($row->DISCCODE ?? null),
                'pdisc_1' => $row->PDISC1 ?? null,
                'pdisc_2' => $row->PDISC2 ?? null,
                'pdisc_3' => $row->PDISC3 ?? null,
                'pdisc_4' => $row->PDISC4 ?? null,
                'pdisc_5' => $row->PDISC5 ?? null,
                'additional_disc' => $row->ADISC ?? null,
                'item_amount' => $row->ITEMAMT ?? null,
                'os_amount' => $row->OSAMT ?? null,
                'os_vat' => $row->OSVAT ?? null,
                'os_qty' => $row->OSQTY ?? null,
                'os_cost' => $row->OSCOST ?? null,
                'pay_amount' => $row->PAYAMT ?? null,
                'balance' => $row->BALANCE ?? null,
                'ret_amount' => $row->RETAMT ?? null,
                'ret_cost' => $row->RETCOST ?? null,
                'disc_amount' => $row->DISCAMT ?? null,
                'item_disc_amount' => $row->IDISCAMT ?? null,
                'doc_status_id' => $this->resolveDocStatusId($row->DOCSTAT ?? null),
                'pay_status_id' => $this->resolvePayStatusId($row->PAYSTAT ?? null),
                'pay_type' => $this->trimOrNull($row->PAYTYPE ?? null),
                'print_type' => $row->PRINTTYPE ?? null,
                'invoicing' => EtlPicklists::mapInvoicing($row->SITYPE ?? null),
                'created_by' => $this->resolveUserId($row->CREATEDUSER ?? null),
                'legacy_created_at' => $this->legacyDateTime($row->CREATEDDATE ?? null, $row->CREATEDTIME ?? null),
                'created_at' => $this->legacyDateTime($row->CREATEDDATE ?? null, $row->CREATEDTIME ?? null) ?? $now,
                'updated_at' => $now,
            ];
        });

        return self::SUCCESS;
    }
}
