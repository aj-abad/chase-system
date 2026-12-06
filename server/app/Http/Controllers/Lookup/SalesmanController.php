<?php

namespace App\Http\Controllers\Lookup;

use App\Models\Salesman;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;

class SalesmanController extends LookupController
{
    protected function model(): string
    {
        return Salesman::class;
    }

    protected function with(): array
    {
        return ['salesmanGroup'];
    }

    protected function orderBy(): array
    {
        return ['code' => 'asc'];
    }

    protected function searchColumns(): array
    {
        return ['code', 'name'];
    }

    protected function filterableColumns(): array
    {
        return ['is_active', 'salesman_group_id'];
    }

    /**
     * Default to active-only salesmen (for pickers) unless the caller asks for
     * everything via ?show_all=1 (the maintenance table).
     */
    protected function baseQuery(Request $request): Builder
    {
        $query = Salesman::query();

        if (! $request->boolean('show_all')) {
            $query->where('is_active', true);
        }

        return $query;
    }

    protected function transformRecord(Model $record): Model
    {
        $record->salesman_group_name = $record->salesmanGroup?->name;

        return $record;
    }

    protected function validationRules(bool $isUpdate = false, ?int $id = null): array
    {
        return [
            // `code` is server-issued, continuing the legacy S<n>VAN series.
            'name' => ['required', 'string', 'max:30'],
            'salesman_group_id' => ['nullable', 'exists:salesman_groups,id'],
            'price_level' => ['nullable', 'integer', 'between:1,7'],
            'type' => ['nullable', 'string', 'max:4'],
            'nature' => ['nullable', 'string', 'max:20'],
            'commission' => ['nullable', 'numeric', 'min:0'],
            'quota' => ['nullable', 'numeric', 'min:0'],
            'is_active' => ['nullable', 'boolean'],
        ];
    }
}
