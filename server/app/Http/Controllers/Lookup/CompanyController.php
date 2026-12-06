<?php

namespace App\Http\Controllers\Lookup;

use App\Models\Company;

class CompanyController extends LookupController
{
    protected function model(): string
    {
        return Company::class;
    }

    protected function validationRules(bool $isUpdate = false, ?int $id = null): array
    {
        return [
            // The legacy numeric code became the primary key, so `id` IS the code
            // and Postgres issues it (preserve_legacy_keys_as_primary migration).
            'name' => ['required', 'string', 'max:50', $isUpdate ? "unique:companies,name,{$id}" : 'unique:companies,name'],
            'address' => ['nullable', 'string', 'max:50'],
            'tin' => ['nullable', 'string', 'max:20'],
        ];
    }
}
