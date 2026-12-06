<?php

namespace App\Http\Controllers\Lookup;

use App\Models\Vehicle;

class VehicleController extends LookupController
{
    protected function model(): string
    {
        return Vehicle::class;
    }

    protected function validationRules(bool $isUpdate = false, ?int $id = null): array
    {
        return [
            // `code` is server-issued (CodeGeneratorService: 001, 002, ...).
            'name' => ['required', 'string', 'max:30'],
            'capacity' => ['nullable', 'numeric'],
            'load' => ['nullable', 'numeric'],
            'tag' => ['nullable', 'in:I,C'],
        ];
    }
}
