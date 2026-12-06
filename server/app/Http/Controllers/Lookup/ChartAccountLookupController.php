<?php

namespace App\Http\Controllers\Lookup;

use App\Models\ChartAccount;

class ChartAccountLookupController extends ReferenceLookupController
{
    protected function model(): string
    {
        return ChartAccount::class;
    }

    protected function searchColumns(): array
    {
        return ['account_code', 'account_title', 'account_description'];
    }

    protected function selectColumns(): array
    {
        return ['id', 'account_code', 'account_title', 'account_description'];
    }

    protected function orderColumn(): string
    {
        return 'account_code';
    }
}
