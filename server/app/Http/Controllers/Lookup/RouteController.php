<?php

namespace App\Http\Controllers\Lookup;

use App\Models\Route;

class RouteController extends LookupController
{
    protected function model(): string
    {
        return Route::class;
    }

    protected function validationRules(bool $isUpdate = false, ?int $id = null): array
    {
        return [
            // `code` is server-issued from the name's initial (CDI-DARAGA -> C3),
            // so the name is required rather than optional.
            'name' => ['required', 'string', 'max:30'],
        ];
    }
}
