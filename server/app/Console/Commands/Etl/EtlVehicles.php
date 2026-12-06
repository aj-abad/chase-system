<?php

namespace App\Console\Commands\Etl;

use App\Models\Vehicle;

class EtlVehicles extends EtlCommand
{
    protected $signature = 'etl:vehicles {--fresh : Truncate target table first}';

    protected $description = 'Migrate VEHICLES from legacy SQL Server to vehicles';

    protected function legacyTable(): string
    {
        return 'VEHICLES';
    }

    protected function model(): string
    {
        return Vehicle::class;
    }

    protected function transformRow(object $row): array
    {
        return [
            'code' => $this->trimOrNull($row->CODE) ?? '',
            'name' => $this->trimOrNull($row->DESC),
            'van_delivery_doc' => $this->nullIfZero($row->T6DOC),
            'busy' => $this->trimOrNull($row->BUSY),
            'tag' => $this->trimOrNull($row->TAG),
            'capacity' => $row->CAPACITY,
            'load' => $row->LOAD,
            'created_by' => $this->resolveUserId($row->CREATEDUSER),
            'updated_by' => $this->resolveUserId($row->UPDATEDUSER),
            'created_at' => $this->legacyDateTime($row->CREATEDDATE, $row->CREATEDTIME),
            'updated_at' => $this->legacyDateTime($row->UPDATEDDATE, $row->UPDATEDTIME),
        ];
    }
}
