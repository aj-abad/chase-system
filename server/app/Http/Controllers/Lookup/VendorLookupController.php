<?php

namespace App\Http\Controllers\Lookup;

use App\Models\Vendor;

class VendorLookupController extends ReferenceLookupController
{
    protected function model(): string
    {
        return Vendor::class;
    }

    protected function searchColumns(): array
    {
        return ['name', 'vendor_code'];
    }

    protected function selectColumns(): array
    {
        return ['id', 'vendor_code', 'name'];
    }

    protected function orderColumn(): string
    {
        return 'name';
    }
}
