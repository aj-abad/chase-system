<?php

namespace App\Console\Commands\Etl;

use App\Models\Route;

class EtlRoutes extends EtlCommand
{
    protected $signature = 'etl:routes {--fresh : Truncate target table first}';

    protected $description = 'Migrate ROUTE from legacy SQL Server to routes';

    protected function legacyTable(): string
    {
        return 'ROUTE';
    }

    protected function model(): string
    {
        return Route::class;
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
