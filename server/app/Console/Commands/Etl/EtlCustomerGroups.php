<?php

namespace App\Console\Commands\Etl;

use App\Models\CustomerGroup;

class EtlCustomerGroups extends EtlCommand
{
    protected $signature = 'etl:customer-groups {--fresh : Truncate target table first}';

    protected $description = 'Migrate CUSTGRP from legacy SQL Server to customer_groups';

    protected function legacyTable(): string
    {
        return 'CUSTGRP';
    }

    protected function model(): string
    {
        return CustomerGroup::class;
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
