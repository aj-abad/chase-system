<?php

namespace App\Console\Commands\Etl;

use App\Models\Area;

class EtlAreas extends EtlCommand
{
    protected $signature = 'etl:areas {--fresh : Truncate target table first}';

    protected $description = 'Migrate AREA from legacy SQL Server to areas';

    protected function legacyTable(): string
    {
        return 'AREA';
    }

    protected function model(): string
    {
        return Area::class;
    }

    protected function transformRow(object $row): array
    {
        return [
            'code' => $this->trimOrNull($row->CODE) ?? '',
            'name' => $this->trimOrNull($row->DESC),
            'created_by' => $this->resolveUserId($row->CREATEDUSER),
            'created_at' => $this->legacyDateTime($row->CREATEDDATE, $row->CREATEDTIME),
            'updated_at' => $this->legacyDateTime($row->CREATEDDATE, $row->CREATEDTIME),
        ];
    }
}
