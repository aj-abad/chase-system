<?php

namespace App\Http\Controllers\Lookup;

use App\Models\Category;
use Illuminate\Database\Eloquent\Model;

class CategoryController extends LookupController
{
    protected function model(): string
    {
        return Category::class;
    }

    protected function with(): array
    {
        return ['classification'];
    }

    protected function orderBy(): array
    {
        return ['classification_id' => 'asc', 'legacy_code' => 'asc'];
    }

    protected function searchColumns(): array
    {
        return ['name', 'legacy_code'];
    }

    protected function transformRecord(Model $record): Model
    {
        $record->classification_name = $record->classification?->name;

        return $record;
    }

    protected function validationRules(bool $isUpdate = false, ?int $id = null): array
    {
        return [
            'classification_id' => ['required', 'exists:classifications,id'],
            // `legacy_code` is server-issued: next free number within the classification.
            'name' => ['required', 'string', 'max:25'],
        ];
    }
}
