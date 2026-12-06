<?php

namespace App\Http\Controllers\Lookup;

use App\Models\Principal;

class PrincipalLookupController extends ReferenceLookupController
{
    protected function model(): string
    {
        return Principal::class;
    }

    protected function searchColumns(): array
    {
        return ['principal_code'];
    }

    protected function selectColumns(): array
    {
        return ['id', 'principal_code'];
    }

    protected function orderColumn(): string
    {
        return 'principal_code';
    }
}
