<?php

namespace App\Http\Controllers\Lookup;

use App\Models\ItemType;

class ItemTypeController extends LookupController
{
    protected function model(): string
    {
        return ItemType::class;
    }

    protected function orderBy(): array
    {
        return ['display_order' => 'asc'];
    }

    protected function validationRules(bool $isUpdate = false, ?int $id = null): array
    {
        return [
            'code' => ['required', 'string', 'size:1', $isUpdate ? "unique:item_types,code,{$id}" : 'unique:item_types,code'],
            'name' => ['required', 'string', 'max:50'],
            'display_order' => ['nullable', 'integer'],
        ];
    }
}
