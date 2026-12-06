<?php

namespace App\Http\Controllers\Lookup;

use App\Models\StockLocation;

class StockLocationController extends LookupController
{
    protected function model(): string
    {
        return StockLocation::class;
    }

    protected function orderBy(): array
    {
        return ['legacy_item_code' => 'asc', 'legacy_location' => 'asc'];
    }

    protected function validationRules(bool $isUpdate = false, ?int $id = null): array
    {
        return [
            'legacy_item_code' => ['required', 'string', 'max:15'],
            'legacy_location' => ['required', 'string', 'max:20'],
            'stocks' => ['nullable', 'numeric'],
        ];
    }
}
