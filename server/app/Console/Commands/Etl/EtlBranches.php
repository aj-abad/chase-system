<?php

namespace App\Console\Commands\Etl;

use App\Models\Branch;

class EtlBranches extends EtlCommand
{
    protected $signature = 'etl:branches {--fresh : Truncate target table first}';

    protected $description = 'Migrate BRANCH from legacy SQL Server to branches';

    protected function legacyTable(): string
    {
        return 'BRANCH';
    }

    protected function model(): string
    {
        return Branch::class;
    }

    protected function transformRow(object $row): array
    {
        return [
            'code' => $this->trimOrNull($row->CODE) ?? '',
            'name' => $this->trimOrNull($row->DESC),
            'address_1' => $this->trimOrNull($row->ADDRESS1),
            'address_2' => $this->trimOrNull($row->ADDRESS2),
            'phone_1' => $this->trimOrNull($row->PHONE1),
            'phone_2' => $this->trimOrNull($row->PHONE2),
            'created_by' => $this->resolveUserId($row->CREATEDUSER),
            'created_at' => $this->legacyDateTime($row->CREATEDDATE, $row->CREATEDTIME),
            'updated_at' => $this->legacyDateTime($row->CREATEDDATE, $row->CREATEDTIME),
        ];
    }
}
