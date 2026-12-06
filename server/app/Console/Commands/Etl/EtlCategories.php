<?php

namespace App\Console\Commands\Etl;

use App\Models\Category;
use App\Models\Classification;

class EtlCategories extends EtlCommand
{
    protected $signature = 'etl:categories {--fresh : Truncate target table first}';

    protected $description = 'Migrate CATEGORY from legacy SQL Server to categories';

    private array $classificationMap = [];

    protected function legacyTable(): string
    {
        return 'CATEGORY';
    }

    protected function model(): string
    {
        return Category::class;
    }

    protected function legacyOrderColumn(): string
    {
        return 'DEPT';
    }

    public function handle(): int
    {
        // Build nested map: $classificationMap[$deptLegacyCode][$classLegacyCode] = id
        Classification::with('department')->get()->each(function ($c) {
            $deptCode = $c->department->id;
            $this->classificationMap[$deptCode][$c->legacy_code] = $c->id;
        });

        return parent::handle();
    }

    protected function transformRow(object $row): array
    {
        $classificationId = $this->classificationMap[$row->DEPT][$row->CLASST] ?? null;

        if ($classificationId === null) {
            $this->warn("Skipping CATEGORY CODE={$row->CODE}: no classification for DEPT={$row->DEPT}, CLASST={$row->CLASST}");

            return [];
        }

        return [
            'classification_id' => $classificationId,
            'legacy_code' => $row->CODE,
            'name' => $this->trimOrNull($row->DESC),
            'created_by' => $this->resolveUserId($row->CREATEDUSER),
            'created_at' => $this->legacyDateTime($row->CREATEDDATE, $row->CREATEDTIME),
            'updated_at' => $this->legacyDateTime($row->CREATEDDATE, $row->CREATEDTIME),
        ];
    }
}
