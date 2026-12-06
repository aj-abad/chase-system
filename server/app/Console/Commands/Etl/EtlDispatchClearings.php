<?php

namespace App\Console\Commands\Etl;

use App\Models\DispatchClearing;
use App\Models\DispatchClearingItem;

class EtlDispatchClearings extends EtlCommand
{
    protected $signature = 'etl:dispatch-clearings {--fresh}';

    protected $description = 'ETL legacy dispatch clearings (TDO1/TDO2)';

    protected function legacyTable(): string
    {
        return 'TDO1';
    }

    protected function model(): string
    {
        return DispatchClearing::class;
    }

    protected function transformRow(object $row): array
    {
        return [];
    }

    public function handle(): int
    {
        $this->loadUserMap();
        $this->upsertTeamLeadersFromLegacy();

        if ($this->option('fresh')) {
            $this->truncateModels([DispatchClearingItem::class, DispatchClearing::class]);
        }

        $now = now()->toDateTimeString();

        $this->info('Migrating TDO1 (dispatch clearings)...');
        $this->migrateTable('TDO1', DispatchClearing::class, 'DOCNO', 1000, function ($row) use ($now) {
            return [
                'id' => $row->DOCNO,
                'doc_date' => $this->legacyDate($row->DOCDATE),
                'delivery_date' => $this->legacyDate($row->DELDATE),
                'location' => $this->trimOrNull($row->LOCATION),
                'wrr_doc' => $this->nullIfZero($row->WRRDOC),
                'rs_doc' => $this->nullIfZero($row->RSDOC),
                'charge_doc' => $this->nullIfZero($row->CHARGEDOC),
                'amount_wrr' => $row->AMTWRR,
                'amount_rs' => $row->AMTRS,
                'amount_ar' => $row->AMTAR,
                'amount_rcm' => $row->AMTRCM,
                'check_count' => $row->CNTCHECK,
                'rs_check' => $row->RSCHECK,
                'rs_cash' => $row->RSCASH,
                'amount_check' => $row->AMTCHECK,
                'amount_cash' => $row->AMTCASH,
                'amount_cm' => $row->AMTCM,
                'amount_cn' => $row->AMTCN,
                'ar_count' => $row->CNTAR,
                'forced_ar_count' => $row->CNTFORCEDAR,
                'unused_check_count' => $row->CNTUNUSEDCHECK,
                'offset_cash' => $row->OFFSETCASH,
                'offset_check' => $row->OFFSETCHECK,
                'offset_total' => $row->OFFSETTOTAL,
                'team_lead_id' => $this->resolveTeamLeadId($row->TLCODE),
                // Legacy TDO1 has no name — snapshot the canonical lookup name.
                'team_lead_name' => $this->resolveTeamLeadName($row->TLCODE),
                'created_by' => $this->resolveUserId($row->CREATEDUSER),
                'updated_by' => $this->resolveUserId($row->UPDATEDUSER),
                'deleted_at' => $this->nullIfZero($row->CANCELLEDDATE)
                    ? $this->legacyDateTime($row->CANCELLEDDATE, $row->CANCELLEDTIME)
                    : null,
                'cancelled_reason' => $this->trimOrNull($row->CANCELLEDREASON),
                'posted_by_id' => $this->resolveUserId($row->POSTEDUSER),
                'posted_at' => $this->legacyDateTime($row->POSTEDDATE, $row->POSTEDTIME),
                'created_at' => $this->legacyDateTime($row->CREATEDDATE, $row->CREATEDTIME) ?? $now,
                'updated_at' => $this->legacyDateTime($row->UPDATEDDATE, $row->UPDATEDTIME) ?? $now,
            ];
        });

        $headerMap = $this->buildMap(DispatchClearing::class, 'id', 'id');

        $this->info('Migrating TDO2 (dispatch clearing items)...');
        $this->migrateTable('TDO2', DispatchClearingItem::class, ['DONO', 'SINO'], 1000, function ($row) use ($headerMap, $now) {
            $headerId = $headerMap[$row->DONO] ?? null;
            if ($headerId === null) {
                return null;
            }

            return [
                'dispatch_clearing_id' => $headerId,
                'si_number' => $row->SINO,
                'customer_code' => $this->legacyCustomerCode($row->CUSTCODE),
                'company' => $this->trimOrNull($row->COMPANY),
                'ar_type' => $this->trimOrNull($row->TYPEAR),
                'gross_amount' => $row->GROSSAMT,
                'cash_amount' => $row->CASHAMT,
                'cm_amount' => $row->CMAMT,
                'check_amount' => $row->CHECKAMT,
                'cn_amount' => $row->CNAMT,
                'unassigned_amount' => $row->UNASSIGNEDAMT,
                'created_at' => $now,
                'updated_at' => $now,
            ];
        });

        return self::SUCCESS;
    }
}
