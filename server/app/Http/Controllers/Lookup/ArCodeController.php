<?php

namespace App\Http\Controllers\Lookup;

use App\Models\ArCode;

class ArCodeController extends LookupController
{
    protected function model(): string
    {
        return ArCode::class;
    }

    protected function validationRules(bool $isUpdate = false, ?int $id = null): array
    {
        return [
            'code' => ['required', 'string', 'max:15', $isUpdate ? "unique:ar_codes,code,{$id}" : 'unique:ar_codes,code'],
        ];
    }
}
