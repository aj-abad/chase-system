<?php

namespace App\Http\Controllers\Lookup;

use App\Models\Program;

class ProgramLookupController extends ReferenceLookupController
{
    protected function model(): string
    {
        return Program::class;
    }

    protected function searchColumns(): array
    {
        return ['program_code', 'description'];
    }

    protected function selectColumns(): array
    {
        return ['id', 'program_code', 'site_code', 'description'];
    }

    protected function orderColumn(): string
    {
        return 'program_code';
    }
}
