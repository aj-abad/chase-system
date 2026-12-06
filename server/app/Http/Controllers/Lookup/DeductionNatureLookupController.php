<?php

namespace App\Http\Controllers\Lookup;

use App\Models\DeductionNature;

class DeductionNatureLookupController extends ReferenceLookupController
{
    protected function model(): string
    {
        return DeductionNature::class;
    }

    protected function searchColumns(): array
    {
        return ['code'];
    }

    protected function selectColumns(): array
    {
        return ['id', 'code'];
    }

    protected function orderColumn(): string
    {
        return 'code';
    }
}
