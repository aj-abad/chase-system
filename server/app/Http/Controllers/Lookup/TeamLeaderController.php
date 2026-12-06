<?php

namespace App\Http\Controllers\Lookup;

use App\Models\TeamLeader;

class TeamLeaderController extends LookupController
{
    protected function model(): string
    {
        return TeamLeader::class;
    }

    protected function orderBy(): array
    {
        return ['name' => 'asc'];
    }

    protected function searchColumns(): array
    {
        return ['name', 'code'];
    }

    protected function validationRules(bool $isUpdate = false, ?int $id = null): array
    {
        return [
            // `code` is server-issued (CodeGeneratorService: 392, 393, ...).
            'name' => ['required', 'string', 'max:50'],
        ];
    }
}
