<?php

namespace App\Console\Commands\Etl;

use App\Models\RoundingRule;

class EtlRoundingRules extends EtlCommand
{
    protected $signature = 'etl:rounding-rules {--fresh : Truncate target table first}';

    protected $description = 'Migrate ROUNDING from legacy SQL Server to rounding_rules';

    protected function legacyTable(): string
    {
        return 'ROUNDING';
    }

    protected function model(): string
    {
        return RoundingRule::class;
    }

    protected function legacyOrderColumn(): string
    {
        return 'CONTROLNO';
    }

    protected function transformRow(object $row): array
    {
        return [
            'id' => $row->CONTROLNO,
            'range_from' => $row->NFROM,
            'range_to' => $row->NTO,
            'value' => $row->NVAL,
            'created_by' => $this->resolveUserId($row->CREATEDUSER),
            'updated_by' => $this->resolveUserId($row->UPDATEDUSER),
            'created_at' => $this->legacyDateTime($row->CREATEDDATE, $row->CREATEDTIME),
            'updated_at' => $this->legacyDateTime($row->UPDATEDDATE, $row->UPDATEDTIME),
        ];
    }
}
