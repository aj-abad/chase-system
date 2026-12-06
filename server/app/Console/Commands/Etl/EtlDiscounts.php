<?php

namespace App\Console\Commands\Etl;

use App\Models\Discount;

class EtlDiscounts extends EtlCommand
{
    protected $signature = 'etl:discounts {--fresh : Truncate target table first}';

    protected $description = 'Migrate DISCOUNT from legacy SQL Server to discounts';

    protected function legacyTable(): string
    {
        return 'DISCOUNT';
    }

    protected function model(): string
    {
        return Discount::class;
    }

    protected function transformRow(object $row): array
    {
        return [
            'code' => $this->trimOrNull($row->CODE) ?? '',
            'name' => $this->trimOrNull($row->DESC),
            'amount' => $row->AMOUNT,
            'max_amount' => $row->MAXAMT,
            'max_sales' => $row->MAXSLS,
            'before_amount' => (bool) $row->BAMT,
            'before_vat' => (bool) $row->BVAT,
            'type' => $this->trimOrNull($row->TYPE),
            'item_type' => $this->nullIfZero($row->ITEMTYPE),
            'taxable' => (bool) $row->TAXABLE,
            'tag' => $this->trimOrNull($row->TAG),
            'created_by' => $this->resolveUserId($row->CREATEDUSER),
            'created_at' => $this->legacyDateTime($row->CREATEDDATE, $row->CREATEDTIME),
            'updated_at' => $this->legacyDateTime($row->CREATEDDATE, $row->CREATEDTIME),
        ];
    }
}
