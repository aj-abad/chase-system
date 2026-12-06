<?php

namespace App\Console\Commands\Etl;

use App\Models\BadOrderType;

class EtlBadOrderTypes extends EtlCommand
{
    protected $signature = 'etl:bad-order-types {--fresh : Truncate target table first}';

    protected $description = 'Migrate BOTYPE from legacy SQL Server to bad_order_types';

    protected function legacyTable(): string
    {
        return 'BOTYPE';
    }

    protected function model(): string
    {
        return BadOrderType::class;
    }

    protected function legacyOrderColumn(): string
    {
        return 'ITYPE';
    }

    protected function transformRow(object $row): array
    {
        return [
            'code' => $this->trimOrNull($row->ITYPE) ?? '',
            'sms_code' => $this->nullIfZero($row->SMSCODE),
            'created_by' => $this->resolveUserId($row->CREATEDUSER),
            'created_at' => $this->legacyDateTime($row->CREATEDDATE, $row->CREATEDTIME),
            'updated_at' => $this->legacyDateTime($row->CREATEDDATE, $row->CREATEDTIME),
        ];
    }
}
