<?php

namespace App\Console\Commands\Etl;

use App\Models\ArCode;

class EtlArCodes extends EtlCommand
{
    protected $signature = 'etl:ar-codes {--fresh : Truncate target table first}';

    protected $description = 'Migrate ARCODE from legacy SQL Server to ar_codes';

    protected function legacyTable(): string
    {
        return 'ARCODE';
    }

    protected function model(): string
    {
        return ArCode::class;
    }

    protected function transformRow(object $row): array
    {
        return [
            'code' => $this->trimOrNull($row->CODE) ?? '',
            'created_by' => $this->resolveUserId($row->CREATEDUSER),
            'created_at' => $this->legacyDateTime($row->CREATEDDATE, $row->CREATEDTIME),
            'updated_at' => $this->legacyDateTime($row->CREATEDDATE, $row->CREATEDTIME),
        ];
    }
}
