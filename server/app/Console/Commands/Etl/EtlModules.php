<?php

namespace App\Console\Commands\Etl;

use App\Models\Module;

class EtlModules extends EtlCommand
{
    protected $signature = 'etl:modules {--fresh : Truncate target table first}';

    protected $description = 'Migrate MODULES from legacy SQL Server to modules';

    protected function legacyTable(): string
    {
        return 'MODULES';
    }

    protected function model(): string
    {
        return Module::class;
    }

    protected function legacyOrderColumn(): string
    {
        return 'GROUP';
    }

    protected function loadUserMap(): void
    {
        // No audit columns on MODULES
    }

    protected function transformRow(object $row): array
    {
        return [
            'group_number' => $row->GROUP,
            'code_number' => $row->CODE,
            'name' => $this->trimOrNull($row->DESC),
            'created_at' => now(),
            'updated_at' => now(),
        ];
    }
}
