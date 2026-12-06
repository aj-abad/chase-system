<?php

namespace App\Console\Commands\Etl;

use App\Models\UnitOfMeasure;

class EtlUnitsOfMeasure extends EtlCommand
{
    protected $signature = 'etl:units-of-measure {--fresh : Truncate target table first}';

    protected $description = 'Migrate UOM from legacy SQL Server to units_of_measure';

    protected function legacyTable(): string
    {
        return 'UOM';
    }

    protected function model(): string
    {
        return UnitOfMeasure::class;
    }

    protected function legacyOrderColumn(): string
    {
        return 'UOM';
    }

    protected function transformRow(object $row): array
    {
        return [
            'code' => $this->trimOrNull($row->UOM) ?? '',
            'conversion' => $row->CONV,
            'alt_description' => $this->trimOrNull($row->ALTDESC),
            'created_by' => $this->resolveUserId($row->CREATEDUSER),
            'created_at' => $this->legacyDateTime($row->CREATEDDATE, $row->CREATEDTIME),
            'updated_at' => $this->legacyDateTime($row->CREATEDDATE, $row->CREATEDTIME),
        ];
    }
}
