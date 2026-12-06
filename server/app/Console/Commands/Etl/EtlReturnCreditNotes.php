<?php

namespace App\Console\Commands\Etl;

use App\Models\Customer;
use App\Models\ReturnCreditNote;

class EtlReturnCreditNotes extends EtlCommand
{
    protected $signature = 'etl:return-credit-notes {--fresh}';

    protected $description = 'ETL legacy return credit notes (TCN1)';

    protected function legacyTable(): string
    {
        return 'TCN1';
    }

    protected function model(): string
    {
        return ReturnCreditNote::class;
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
            $this->truncateModels([
                ReturnCreditNote::class,
            ]);
        }

        $now = now()->toDateTimeString();

        // TCN1 → return_credit_notes
        // Note: TCN1 has no doc_date column; doc_date is left null.
        $this->info('Migrating TCN1 (return credit notes)...');
        $this->migrateTable('TCN1', ReturnCreditNote::class, 'DOCNO', 1000, function ($row) use ($customerMap, $now) {
            $custCode = $this->legacyCustomerCode($row->CUSTCODE);

            return [
                'id' => $row->DOCNO,
                'si_number' => $this->nullIfZero($row->SINO),
                'customer_id' => $custCode ? ($customerMap[$custCode] ?? null) : null,
                'company' => $this->trimOrNull($row->COMPANY),
                'amount' => $row->AMOUNT,
                'vatable_amount' => $row->VAMT,
                'credit_amount' => $row->CAMT,
                'doc_status_id' => $this->resolveDocStatusId($row->DOCSTAT ?? null),
                'pay_status_id' => $this->resolvePayStatusId($row->PAYSTAT),
                'remarks' => $this->trimOrNull($row->REMARKS),
                'ref_doc' => $this->nullIfZero($row->REFDOC),
                'ref_type' => $this->trimOrNull($row->REFTYPE),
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
