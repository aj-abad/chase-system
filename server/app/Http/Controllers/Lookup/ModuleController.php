<?php

namespace App\Http\Controllers\Lookup;

use App\Models\Module;

class ModuleController extends LookupController
{
    protected function model(): string
    {
        return Module::class;
    }

    protected function orderBy(): array
    {
        return ['group_number' => 'asc', 'code_number' => 'asc'];
    }

    protected function validationRules(bool $isUpdate = false, ?int $id = null): array
    {
        return [
            'group_number' => ['required', 'integer'],
            // `code_number` is server-issued: next free number within the group.
            'name' => ['required', 'string', 'max:50'],
        ];
    }
}
