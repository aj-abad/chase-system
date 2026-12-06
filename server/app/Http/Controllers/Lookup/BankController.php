<?php

namespace App\Http\Controllers\Lookup;

use App\Models\Bank;

class BankController extends LookupController
{
    protected function model(): string
    {
        return Bank::class;
    }

    protected function validationRules(bool $isUpdate = false, ?int $id = null): array
    {
        return [
            // `code` is server-issued (CodeGeneratorService: 044, 045, ...).
            'name' => ['required', 'string', 'max:20'],
            'address' => ['nullable', 'string', 'max:50'],
            'remarks' => ['nullable', 'string', 'max:50'],
        ];
    }
}
