<?php

namespace App\Http\Controllers\Lookup;

use App\Models\DepositoryAccount;

class DepositoryAccountController extends LookupController
{
    protected function model(): string
    {
        return DepositoryAccount::class;
    }

    protected function validationRules(bool $isUpdate = false, ?int $id = null): array
    {
        return [
            // The legacy numeric code became the primary key, so `id` IS the code
            // and Postgres issues it (preserve_legacy_keys_as_primary migration).
            'bank' => ['nullable', 'string', 'max:20'],
            'account_number' => ['nullable', 'string', 'max:30'],
            'account_name' => ['nullable', 'string', 'max:50'],
        ];
    }
}
