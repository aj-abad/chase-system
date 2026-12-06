<?php

namespace App\Console\Commands\Etl;

use App\Models\Department;

class EtlDepartments extends EtlCommand
{
    protected $signature = 'etl:departments {--fresh : Truncate target table first}';

    protected $description = 'Migrate DEPTS from legacy SQL Server to departments';

    protected function legacyTable(): string
    {
        return 'DEPTS';
    }

    protected function model(): string
    {
        return Department::class;
    }

    protected function transformRow(object $row): array
    {
        return [
            'id' => $row->CODE,
            'name' => $this->trimOrNull($row->DESC),
            'tag' => $this->trimOrNull($row->TAG),
            'created_by' => $this->resolveUserId($row->CREATEDUSER),
            'created_at' => $this->legacyDateTime($row->CREATEDDATE, $row->CREATEDTIME),
            'updated_at' => $this->legacyDateTime($row->CREATEDDATE, $row->CREATEDTIME),
        ];
    }
}
