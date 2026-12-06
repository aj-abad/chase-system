<?php

namespace App\Http\Controllers\Lookup;

use App\Models\AddOn;

class AddOnController extends LookupController
{
    protected function model(): string
    {
        return AddOn::class;
    }

    protected function validationRules(bool $isUpdate = false, ?int $id = null): array
    {
        return [
            // `code` is server-issued (CodeGeneratorService: 01, 02, ...).
            'name' => ['required', 'string', 'max:20'],
            'amount' => ['nullable', 'numeric'],
            'max_amount' => ['nullable', 'numeric'],
            'before_amount' => ['nullable', 'boolean'],
            'before_vat' => ['nullable', 'boolean'],
            'type' => ['nullable', 'string', 'max:1'],
        ];
    }
}
