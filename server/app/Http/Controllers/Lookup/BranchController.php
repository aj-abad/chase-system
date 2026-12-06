<?php

namespace App\Http\Controllers\Lookup;

use App\Models\Branch;

class BranchController extends LookupController
{
    protected function model(): string
    {
        return Branch::class;
    }

    protected function validationRules(bool $isUpdate = false, ?int $id = null): array
    {
        return [
            // `code` is server-issued (CodeGeneratorService: 205, 206, ...).
            'name' => ['required', 'string', 'max:40'],
            'address_1' => ['nullable', 'string', 'max:40'],
            'address_2' => ['nullable', 'string', 'max:40'],
            'phone_1' => ['nullable', 'string', 'max:15'],
            'phone_2' => ['nullable', 'string', 'max:15'],
        ];
    }
}
