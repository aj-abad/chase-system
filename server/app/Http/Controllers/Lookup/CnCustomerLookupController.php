<?php

namespace App\Http\Controllers\Lookup;

use App\Models\CnCustomer;

class CnCustomerLookupController extends ReferenceLookupController
{
    protected function model(): string
    {
        return CnCustomer::class;
    }

    protected function searchColumns(): array
    {
        return ['legacy_code', 'name'];
    }

    protected function selectColumns(): array
    {
        return ['id', 'legacy_code', 'name'];
    }

    protected function orderColumn(): string
    {
        return 'legacy_code';
    }
}
