<?php

namespace App\Http\Controllers\Lookup;

use App\Models\CustomerGroup;

class CustomerGroupController extends LookupController
{
    protected function model(): string
    {
        return CustomerGroup::class;
    }

    protected function validationRules(bool $isUpdate = false, ?int $id = null): array
    {
        return [
            // `code` mirrors the name (legacy held one DESC in both columns),
            // so the uniqueness check belongs on the name the user types.
            'name' => [
                'required', 'string', 'max:25',
                $isUpdate ? "unique:customer_groups,code,{$id}" : 'unique:customer_groups,code',
            ],
        ];
    }
}
