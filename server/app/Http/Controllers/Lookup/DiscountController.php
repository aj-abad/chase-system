<?php

namespace App\Http\Controllers\Lookup;

use App\Models\Discount;

class DiscountController extends LookupController
{
    protected function model(): string
    {
        return Discount::class;
    }

    protected function validationRules(bool $isUpdate = false, ?int $id = null): array
    {
        return [
            // `code` is server-issued (CodeGeneratorService: 01, 02, ...).
            'name' => ['required', 'string', 'max:20'],
            'amount' => ['nullable', 'numeric'],
            'max_amount' => ['nullable', 'numeric'],
            'max_sales' => ['nullable', 'numeric'],
            'before_amount' => ['nullable', 'boolean'],
            'before_vat' => ['nullable', 'boolean'],
            'type' => ['nullable', 'string', 'max:1'],
            'item_type' => ['nullable', 'integer'],
            'taxable' => ['nullable', 'boolean'],
        ];
    }
}
