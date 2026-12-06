<?php

namespace App\Http\Controllers\Lookup;

use App\Models\RoundingRule;

class RoundingRuleController extends LookupController
{
    protected function model(): string
    {
        return RoundingRule::class;
    }

    protected function validationRules(bool $isUpdate = false, ?int $id = null): array
    {
        return [
            // The legacy numeric code became the primary key, so `id` IS the code
            // and Postgres issues it (preserve_legacy_keys_as_primary migration).
            'range_from' => ['nullable', 'numeric'],
            'range_to' => ['nullable', 'numeric'],
            'value' => ['nullable', 'numeric'],
        ];
    }
}
