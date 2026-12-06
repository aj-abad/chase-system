<?php

namespace App\Http\Controllers\Lookup;

use App\Models\SalesmanPhone;
use Illuminate\Database\Eloquent\Model;

class SalesmanPhoneController extends LookupController
{
    protected function model(): string
    {
        return SalesmanPhone::class;
    }

    protected function with(): array
    {
        return ['salesman:id,name,code'];
    }

    protected function orderBy(): array
    {
        return ['phone' => 'asc'];
    }

    protected function searchColumns(): array
    {
        return ['phone', 'label'];
    }

    protected function filterableColumns(): array
    {
        return ['salesman_id', 'is_active'];
    }

    protected function transformRecord(Model $record): Model
    {
        $record->salesman_name = $record->salesman?->name;

        return $record;
    }

    protected function validationRules(bool $isUpdate = false, ?int $id = null): array
    {
        return [
            'salesman_id' => ['required', 'exists:salesmen,id'],
            'phone' => [
                'required', 'string', 'max:20',
                $isUpdate ? "unique:salesman_phones,phone,{$id}" : 'unique:salesman_phones,phone',
            ],
            'label' => ['nullable', 'string', 'max:40'],
            'is_active' => ['nullable', 'boolean'],
        ];
    }
}
