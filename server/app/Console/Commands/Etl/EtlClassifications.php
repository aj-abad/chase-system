<?php

namespace App\Console\Commands\Etl;

use App\Models\Classification;
use App\Models\Department;

class EtlClassifications extends EtlCommand
{
    protected $signature = 'etl:classifications {--fresh : Truncate target table first}';

    protected $description = 'Migrate CLASST from legacy SQL Server to classifications';

    private array $departmentMap = [];

    protected function legacyTable(): string
    {
        return 'CLASST';
    }

    protected function model(): string
    {
        return Classification::class;
    }

    protected function legacyOrderColumn(): string
    {
        return 'DEPT';
    }

    public function handle(): int
    {
        // Department id == legacy code (preserved as PK), so this map is identity.
        $this->departmentMap = Department::pluck('id', 'id')->toArray();

        return parent::handle();
    }

    protected function transformRow(object $row): array
    {
        return [
            'department_id' => $this->departmentMap[$row->DEPT] ?? null,
            'legacy_code' => $row->CODE,
            'name' => $this->trimOrNull($row->DESC),
            'created_by' => $this->resolveUserId($row->CREATEDUSER),
            'created_at' => $this->legacyDateTime($row->CREATEDDATE, $row->CREATEDTIME),
            'updated_at' => $this->legacyDateTime($row->CREATEDDATE, $row->CREATEDTIME),
        ];
    }
}
