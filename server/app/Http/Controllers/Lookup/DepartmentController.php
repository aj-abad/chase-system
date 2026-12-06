<?php

namespace App\Http\Controllers\Lookup;

use App\Models\Department;

class DepartmentController extends LookupController
{
    protected function model(): string
    {
        return Department::class;
    }

    protected function with(): array
    {
        return ['classifications'];
    }

    protected function validationRules(bool $isUpdate = false, ?int $id = null): array
    {
        return [
            // The legacy numeric code became the primary key, so `id` IS the code
            // and Postgres issues it (preserve_legacy_keys_as_primary migration).
            'name' => ['required', 'string', 'max:25'],
            'tag' => ['nullable', 'in:I,C'],
        ];
    }
}
