<?php

namespace App\Http\Controllers\Lookup;

use App\Models\SubCategory;
use Illuminate\Database\Eloquent\Model;

class SubCategoryController extends LookupController
{
    protected function model(): string
    {
        return SubCategory::class;
    }

    protected function with(): array
    {
        return ['category'];
    }

    protected function orderBy(): array
    {
        return ['category_id' => 'asc', 'legacy_code' => 'asc'];
    }

    protected function searchColumns(): array
    {
        return ['name', 'legacy_code'];
    }

    protected function transformRecord(Model $record): Model
    {
        $record->category_name = $record->category?->name;

        return $record;
    }

    protected function validationRules(bool $isUpdate = false, ?int $id = null): array
    {
        return [
            'category_id' => ['required', 'exists:categories,id'],
            // `legacy_code` is server-issued: next free number within the category.
            'name' => ['required', 'string', 'max:25'],
        ];
    }
}
