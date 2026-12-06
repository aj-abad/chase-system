<?php

namespace App\Console\Commands\Etl;

use App\Models\Company;

class EtlCompanies extends EtlCommand
{
    protected $signature = 'etl:companies {--fresh : Truncate target table first}';

    protected $description = 'Migrate COMSELF from legacy SQL Server to companies';

    protected function legacyTable(): string
    {
        return 'COMSELF';
    }

    protected function model(): string
    {
        return Company::class;
    }

    protected function transformRow(object $row): array
    {
        return [
            'id' => $row->CODE,
            'name' => $this->trimOrNull($row->NAME),
            'address' => $this->trimOrNull($row->ADDRESS),
            'tin' => $this->trimOrNull($row->TIN),
            'created_by' => $this->resolveUserId($row->CREATEDBY),
            'updated_by' => $this->resolveUserId($row->UPDATEDUSER),
            'created_at' => $this->legacyDateTime($row->CREATEDDATE, $row->CREATEDTIME),
            'updated_at' => $this->legacyDateTime($row->UPDATEDDATE, $row->UPDATEDTIME),
        ];
    }
}
