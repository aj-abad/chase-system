<?php

namespace App\Http\Controllers\Lookup;

use App\Models\Area;

class AreaController extends LookupController
{
    protected function model(): string
    {
        return Area::class;
    }

    protected function validationRules(bool $isUpdate = false, ?int $id = null): array
    {
        return [
            // `code` is server-issued from the name's initial (BACACAY -> B7),
            // so the name is required rather than optional.
            'name' => ['required', 'string', 'max:30'],
        ];
    }
}
