<?php

namespace App\Http\Controllers\Lookup;

use App\Models\UnitOfMeasure;

class UnitOfMeasureController extends LookupController
{
    protected function model(): string
    {
        return UnitOfMeasure::class;
    }

    protected function validationRules(bool $isUpdate = false, ?int $id = null): array
    {
        return [
            'code' => ['required', 'string', 'max:6', $isUpdate ? "unique:units_of_measure,code,{$id}" : 'unique:units_of_measure,code'],
            'conversion' => ['nullable', 'numeric'],
            'alt_description' => ['nullable', 'string', 'max:10'],
        ];
    }
}
