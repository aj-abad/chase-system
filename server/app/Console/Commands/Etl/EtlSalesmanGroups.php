<?php

namespace App\Console\Commands\Etl;

use App\Models\SalesmanGroup;

class EtlSalesmanGroups extends EtlCommand
{
    protected $signature = 'etl:salesman-groups {--fresh : Truncate target table first}';

    protected $description = 'Migrate SMANGRP from legacy SQL Server to salesman_groups';

    protected function legacyTable(): string
    {
        return 'SMANGRP';
    }

    protected function model(): string
    {
        return SalesmanGroup::class;
    }

    protected function legacyOrderColumn(): string
    {
        return 'DESC';
    }

    protected function transformRow(object $row): array
    {
        $desc = $this->trimOrNull($row->DESC) ?? '';

        return [
            'code' => $desc,
            'name' => $desc,
            'created_by' => $this->resolveUserId($row->CREATEDUSER),
            'created_at' => $this->legacyDateTime($row->CREATEDDATE, $row->CREATEDTIME),
            'updated_at' => $this->legacyDateTime($row->CREATEDDATE, $row->CREATEDTIME),
        ];
    }
}
