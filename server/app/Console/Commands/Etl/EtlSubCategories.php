<?php

namespace App\Console\Commands\Etl;

use App\Models\Category;
use App\Models\SubCategory;

class EtlSubCategories extends EtlCommand
{
    protected $signature = 'etl:sub-categories {--fresh : Truncate target table first}';

    protected $description = 'Migrate SUBCAT from legacy SQL Server to sub_categories';

    private array $categoryMap = [];

    protected function legacyTable(): string
    {
        return 'SUBCAT';
    }

    protected function model(): string
    {
        return SubCategory::class;
    }

    protected function legacyOrderColumn(): string
    {
        return 'DEPT';
    }

    public function handle(): int
    {
        // Build nested map: $categoryMap[$classificationId][$catLegacyCode] = id
        Category::all()->each(function ($c) {
            $this->categoryMap[$c->classification_id][$c->legacy_code] = $c->id;
        });

        return parent::handle();
    }

    protected function transformRow(object $row): array
    {
        // Need to resolve the classification first to find the category
        // SUBCAT has DEPT, CLASST, CATEGORY, CODE — we need to go through the chain
        $classificationId = null;
        $categoryId = null;

        // Look up classification via department + classt code
        $classifications = \App\Models\Classification::where('legacy_code', $row->CLASST)
            ->whereHas('department', fn ($q) => $q->where('id', $row->DEPT))
            ->first();

        if ($classifications) {
            $classificationId = $classifications->id;
            $categoryId = $this->categoryMap[$classificationId][$row->CATEGORY] ?? null;
        }

        if ($categoryId === null) {
            $this->warn("Skipping SUBCAT CODE={$row->CODE}: no category for DEPT={$row->DEPT}, CLASST={$row->CLASST}, CATEGORY={$row->CATEGORY}");

            return [];
        }

        return [
            'category_id' => $categoryId,
            'legacy_code' => $row->CODE,
            'name' => $this->trimOrNull($row->DESC),
            'created_by' => $this->resolveUserId($row->CREATEDUSER),
            'created_at' => $this->legacyDateTime($row->CREATEDDATE, $row->CREATEDTIME),
            'updated_at' => $this->legacyDateTime($row->CREATEDDATE, $row->CREATEDTIME),
        ];
    }
}
