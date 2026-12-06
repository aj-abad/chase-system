<?php

namespace App\Http\Controllers\Lookup;

use App\Models\CustomerType;

class CustomerTypeController extends LookupController
{
    protected function model(): string
    {
        return CustomerType::class;
    }

    protected function validationRules(bool $isUpdate = false, ?int $id = null): array
    {
        return [
            // `code` mirrors the name (legacy held one DESC in both columns),
            // so the uniqueness check belongs on the name the user types.
            'name' => [
                'required', 'string', 'max:25',
                $isUpdate ? "unique:customer_types,code,{$id}" : 'unique:customer_types,code',
            ],
        ];
    }
}
