<?php

namespace App\Services;

use App\Models\Item;
use Illuminate\Validation\ValidationException;

class SupplierItemGuard
{
    /** Reject lines belonging to another supplier, including direct API writes. */
    public static function validate(array $lines, ?int $supplierId, string $key = 'items', string $field = 'item_id'): void
    {
        if (! $supplierId) {
            return;
        }
        $items = Item::whereIn($field === 'item_code' ? 'code' : 'id', array_column($lines, $field))->get()->keyBy($field === 'item_code' ? 'code' : 'id');
        foreach ($lines as $index => $line) {
            $item = $items->get($line[$field] ?? null);
            if (! $item || (int) $item->supplier_id !== $supplierId) {
                throw ValidationException::withMessages(["{$key}.{$index}.{$field}" => 'Select an item belonging to the document supplier.']);
            }
        }
    }
}
