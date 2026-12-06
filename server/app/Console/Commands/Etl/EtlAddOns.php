<?php

namespace App\Console\Commands\Etl;

use App\Models\AddOn;

class EtlAddOns extends EtlCommand
{
    protected $signature = 'etl:add-ons {--fresh : Truncate target table first}';

    protected $description = 'Migrate ADDON from legacy SQL Server to add_ons';

    protected function legacyTable(): string
    {
        return 'ADDON';
    }

    protected function model(): string
    {
        return AddOn::class;
    }

    protected function transformRow(object $row): array
    {
        return [
            'code' => $this->trimOrNull($row->CODE) ?? '',
            'name' => $this->trimOrNull($row->DESC),
            'amount' => $row->AMOUNT,
            'max_amount' => $row->MAXAMT,
            'before_amount' => (bool) $row->BAMT,
            'before_vat' => (bool) $row->BVAT,
            'type' => $this->trimOrNull($row->TYPE),
            'created_by' => $this->resolveUserId($row->CREATEDUSER),
            'created_at' => $this->legacyDateTime($row->CREATEDDATE, $row->CREATEDTIME),
            'updated_at' => $this->legacyDateTime($row->CREATEDDATE, $row->CREATEDTIME),
        ];
    }
}
