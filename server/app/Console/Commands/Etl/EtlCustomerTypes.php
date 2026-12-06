<?php

namespace App\Console\Commands\Etl;

use App\Models\CustomerType;

class EtlCustomerTypes extends EtlCommand
{
    protected $signature = 'etl:customer-types {--fresh : Truncate target table first}';

    protected $description = 'Migrate CUSTTYPE from legacy SQL Server to customer_types';

    protected function legacyTable(): string
    {
        return 'CUSTTYPE';
    }

    protected function model(): string
    {
        return CustomerType::class;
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
