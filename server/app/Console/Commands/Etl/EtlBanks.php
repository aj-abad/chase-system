<?php

namespace App\Console\Commands\Etl;

use App\Models\Bank;

class EtlBanks extends EtlCommand
{
    protected $signature = 'etl:banks {--fresh : Truncate target table first}';

    protected $description = 'Migrate BANKLIST from legacy SQL Server to banks';

    protected function legacyTable(): string
    {
        return 'BANKLIST';
    }

    protected function model(): string
    {
        return Bank::class;
    }

    protected function transformRow(object $row): array
    {
        return [
            'code' => $this->trimOrNull($row->CODE) ?? '',
            'name' => $this->trimOrNull($row->NAME),
            'address' => $this->trimOrNull($row->ADDRESS),
            'remarks' => $this->trimOrNull($row->REMARKS),
            'created_by' => $this->resolveUserId($row->CREATEDUSER),
            'created_at' => $this->legacyDateTime($row->CREATEDDATE, $row->CREATEDTIME),
            'updated_at' => $this->legacyDateTime($row->CREATEDDATE, $row->CREATEDTIME),
        ];
    }
}
