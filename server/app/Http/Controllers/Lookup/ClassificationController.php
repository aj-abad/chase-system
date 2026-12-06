<?php

namespace App\Http\Controllers\Lookup;

use App\Models\Classification;
use Illuminate\Database\Eloquent\Model;

class ClassificationController extends LookupController
{
    protected function model(): string
    {
        return Classification::class;
    }

    protected function with(): array
    {
        return ['department'];
    }

    protected function orderBy(): array
    {
        return ['department_id' => 'asc', 'legacy_code' => 'asc'];
    }

    protected function searchColumns(): array
    {
        return ['name', 'legacy_code'];
    }

    protected function transformRecord(Model $record): Model
    {
        $record->department_name = $record->department?->name;

        return $record;
    }

    protected function validationRules(bool $isUpdate = false, ?int $id = null): array
    {
        return [
            'department_id' => ['required', 'exists:departments,id'],
            // `legacy_code` is server-issued: next free number within the department.
            'name' => ['required', 'string', 'max:25'],
        ];
    }
}
