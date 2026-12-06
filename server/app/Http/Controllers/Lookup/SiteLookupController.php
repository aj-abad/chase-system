<?php

namespace App\Http\Controllers\Lookup;

use App\Models\Site;

class SiteLookupController extends ReferenceLookupController
{
    protected function model(): string
    {
        return Site::class;
    }

    protected function searchColumns(): array
    {
        return ['site_code'];
    }

    protected function selectColumns(): array
    {
        return ['id', 'site_code'];
    }

    protected function orderColumn(): string
    {
        return 'site_code';
    }
}
