<?php

namespace App\Console\Commands\Etl;

use App\Models\Customer;
use App\Models\DocStatus;
use App\Models\Item;
use App\Models\PayStatus;
use App\Models\PickupAuthority;
use App\Models\PickupAuthorityItem;

class EtlPickupAuthorities extends EtlCommand
{
    protected $signature = 'etl:pickup-authorities {--fresh}';

    protected $description = 'ETL legacy pickup authorities (TCMA1/TCMA2)';

    protected function legacyTable(): string
    {
        return 'TCMA1';
    }

    protected function model(): string
    {
        return PickupAuthority::class;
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
            $this->truncateModels([PickupAuthorityItem::class, PickupAuthority::class]);
        }

        $now = now()->toDateTimeString();

        $this->info('Migrating TCMA1 (pickup authorities)...');
        $this->migrateTable('TCMA1', PickupAuthority::class, 'DOCNO', 1000, function ($row) use ($customerMap, $now) {
            $custCode = $this->legacyCustomerCode($row->CUSTCODE);
            $custCode = $custCode !== null ? rtrim($custCode, ',') : null;

            $docStatusId = $this->resolveDocStatusId($row->DOCSTAT);
            $payStatusId = $this->resolvePayStatusId($row->PAYSTAT ?? null);

            // Once a pickup authority is posted onward (POSTED/PRINTED/CLEARED)
            // it lives in the memo pay workflow and must carry a pay status, but
            // legacy PAYSTAT is blank for some of these rows. Default them to
            // UNCLAIMED to match their siblings (CLEARED rows that DO have a pay
            // status are UNCLAIMED, never CLAIMED) and mirror what
            // PickupAuthorityController::post() sets for app-created rows.
            // OPEN/SCANNING (pre-post) and CANCELLED keep their legacy value —
            // blank stays blank.
            $postedOnward = array_filter([
                DocStatus::idFor('POSTED'),
                DocStatus::idFor('PRINTED'),
                DocStatus::idFor('CLEARED'),
            ]);
            if ($payStatusId === null && in_array($docStatusId, $postedOnward, true)) {
                $payStatusId = PayStatus::idFor('UNCLAIMED');
            }

            return [
                'id' => $row->DOCNO,
                'cm_date' => $this->legacyDate($row->CMDATE ?? null),
                'si_number' => $this->nullIfZero($row->SINO ?? null),
                'si_date' => $this->legacyDate($row->SIDATE ?? null),
                'si_amount' => $row->SIAMT ?? null,
                'ref_no' => $this->trimOrNull($row->REFNO ?? null),
                'ref_date' => $this->legacyDate($row->REFDATE ?? null),
                'doc_date' => $this->legacyDate($row->CMDATE ?? null),
                'customer_id' => $custCode ? ($customerMap[$custCode] ?? null) : null,
                'company' => $this->trimOrNull($row->COMPANY),
                'customer_group_id' => $this->resolveCustomerGroupId($row->CUSTGRP ?? null),
                'salesman_id' => $this->resolveSalesmanId($row->SMANCODE),
                'location' => $this->trimOrNull($row->LOCATION),
                'due_date' => $this->legacyDate($row->DUEDATE ?? null),
                'remarks' => $this->trimOrNull($row->REMARKS),
                'gross_amount' => $row->GROSSAMT ?? null,
                'disc_code' => $this->nullIfZero($row->DISCCODE ?? null),
                'pdisc_1' => $row->PDISC1 ?? null,
                'pdisc_2' => $row->PDISC2 ?? null,
                'pdisc_3' => $row->PDISC3 ?? null,
                'pdisc_4' => $row->PDISC4 ?? null,
                'pdisc_5' => $row->PDISC5 ?? null,
                'additional_disc' => $row->ADISC ?? null,
                'item_amount' => $row->ITEMAMT ?? null,
                'cm_amount' => $row->CMAMT ?? null,
                'cm_vat' => $row->CMVAT ?? null,
                'cm_qty' => $row->CMQTY ?? null,
                'cm_cost' => $row->CMCOST ?? null,
                'disc_amount' => $row->DISCAMT ?? null,
                'item_disc_amount' => $row->IDISCAMT ?? null,
                'doc_type' => $this->trimOrNull($row->DOCTYPE),
                'doc_status_id' => $docStatusId,
                'pay_status_id' => $payStatusId,
                'scan_tag' => $this->normalizeTagBool($row->SCANTAG),
                'volume' => $row->VOLUME ?? null,
                'uom_volume' => $this->trimOrNull($row->UOMVOL ?? null),
                'weight' => $row->WEIGHT ?? null,
                'uom_weight' => $this->trimOrNull($row->UOMWGT ?? null),
                'posted_by_id' => $this->resolveUserId($row->POSTEDUSER ?? null),
                'posted_at' => $this->legacyDateTime($row->POSTEDDATE ?? null, $row->POSTEDTIME ?? null),
                'printed_by_id' => $this->resolveUserId($row->PRINTEDUSER ?? null),
                'printed_at' => $this->legacyDateTime($row->PRINTEDDATE ?? null, $row->PRINTEDTIME ?? null),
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

        $headerMap = $this->buildMap(PickupAuthority::class, 'id', 'id');
        $itemMap = $this->buildMap(Item::class, 'id', 'code', fn($q) => $q->whereNotNull('code'));

        $this->info('Migrating TCMA2 (pickup authority items)...');
        $this->migrateTable('TCMA2', PickupAuthorityItem::class, ['DOCNO', 'RECNO'], 1000, function ($row) use ($headerMap, $itemMap, $now) {
            $headerId = $headerMap[$row->DOCNO] ?? null;
            if ($headerId === null) {
                return null;
            }

            $itemCode = $this->trimOrNull($row->ITEMCODE);

            return [
                'pickup_authority_id' => $headerId,
                'cm_date' => $this->legacyDate($row->CMDATE ?? null),
                'si_number' => $row->SINO ?? null,
                'si_date' => $this->legacyDate($row->SIDATE ?? null),
                'customer_code' => $this->legacyCustomerCode($row->CUSTCODE ?? null),
                'line_number' => $row->RECNO,
                'item_id' => $itemCode ? ($itemMap[$itemCode] ?? null) : null,
                'item_description' => $this->trimOrNull($row->ITEMDESC),
                'price_level' => $row->PRICELEVEL ?? null,
                'qty' => $row->QTY,
                'uom' => $this->trimOrNull($row->UOM),
                'conversion' => $row->CONV,
                'price' => $row->PRICE ?? null,
                'amount' => $row->AMOUNT ?? null,
                'gross' => $row->GROSS ?? null,
                'vat' => $row->VAT ?? null,
                'disc_code' => $row->DISCCODE ?? null,
                'disc_1' => $row->DISC1 ?? null,
                'disc_2' => $row->DISC2 ?? null,
                'disc_3' => $row->DISC3 ?? null,
                'disc_4' => $row->DISC4 ?? null,
                'disc_5' => $row->DISC5 ?? null,
                'disc_amount' => $row->DISCA ?? null,
                'disc_total' => $row->DISCAMT ?? null,
                'net_cost' => $row->NETCOST ?? null,
                'unit_net_cost' => $row->UNETCOST ?? null,
                'si_qty' => $row->SIQTY ?? null,
                'si_conversion' => $row->SICONV ?? null,
                'ret_type' => $this->trimOrNull($row->RETTYPE ?? null),
                'location' => $this->trimOrNull($row->LOCATION ?? null),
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
                'serial_no' => $this->trimOrNull($row->SERIALNO ?? null),
                'lot_no' => $this->trimOrNull($row->LOTNO ?? null),
                'expiry' => $this->legacyDate($row->EXPIRY ?? null),
                'scan_qty' => $row->SCANQTY,
                'scan_conversion' => $row->SCANCONV,
                'tag' => $this->trimOrNull($row->TAG ?? null),
                'is_processed' => (bool) ($row->PTAG ?? false),
                'si_rec_no' => $this->nullIfZero($row->SIRECNO ?? null),
                'volume' => $row->VOLUME ?? null,
                'uom_volume' => $this->trimOrNull($row->UOMVOL ?? null),
                'weight' => $row->WEIGHT ?? null,
                'uom_weight' => $this->trimOrNull($row->UOMWGT ?? null),
                'created_at' => $now,
                'updated_at' => $now,
            ];
        });

        return self::SUCCESS;
    }
}
