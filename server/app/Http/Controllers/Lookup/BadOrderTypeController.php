<?php

namespace App\Http\Controllers\Lookup;

use App\Models\BadOrderType;

class BadOrderTypeController extends LookupController
{
    protected function model(): string
    {
        return BadOrderType::class;
    }

    protected function validationRules(bool $isUpdate = false, ?int $id = null): array
    {
        return [
            'code' => ['required', 'string', 'max:20', $isUpdate ? "unique:bad_order_types,code,{$id}" : 'unique:bad_order_types,code'],
            'sms_code' => ['nullable', 'integer'],
        ];
    }
}
