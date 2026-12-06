<?php

namespace App\Http\Controllers;

use App\Models\CustomerDiscount;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class CustomerDiscountController extends Controller
{
    private const EAGER = ['customer:id,code,name', 'supplier:id,code,name'];

    public function index(Request $request): JsonResponse
    {
        $query = CustomerDiscount::with(self::EAGER);

        if ($search = $request->input('search')) {
            $query->where(function ($q) use ($search) {
                $q->where('supplier_name', 'ilike', "%{$search}%")
                    ->orWhere('discount_tag', 'ilike', "%{$search}%")
                    ->orWhereHas('customer', fn ($sq) => $sq->where('name', 'ilike', "%{$search}%")
                        ->orWhere('code', 'ilike', "%{$search}%"))
                    ->orWhereHas('supplier', fn ($sq) => $sq->where('name', 'ilike', "%{$search}%")
                        ->orWhere('code', 'ilike', "%{$search}%"));
            });
        }

        if ($request->filled('customer_id')) {
            $query->whereIn('customer_id', explode(',', $request->input('customer_id')));
        }
        if ($request->filled('supplier_id')) {
            $query->whereIn('supplier_id', explode(',', $request->input('supplier_id')));
        }

        $perPage = $request->input('per_page', 100);
        $sortBy = $request->input('sort_by', 'id');
        $sortDirection = in_array($request->input('sort_direction'), ['asc', 'desc'])
            ? $request->input('sort_direction') : 'desc';

        $sortableColumns = ['id', 'supplier_name', 'discount_1', 'discount_tag', 'funding_source'];
        $query->orderBy(in_array($sortBy, $sortableColumns) ? $sortBy : 'id', $sortDirection);

        return response()->json($query->paginate($perPage));
    }

    public function show(int $id): JsonResponse
    {
        return response()->json(CustomerDiscount::with(self::EAGER)->findOrFail($id));
    }

    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate($this->rules($request));
        $validated['created_by'] = $request->user()?->id;

        $discount = CustomerDiscount::create($validated);

        return response()->json($discount->load(self::EAGER), 201);
    }

    public function update(Request $request, int $id): JsonResponse
    {
        $discount = CustomerDiscount::findOrFail($id);

        $validated = $request->validate($this->rules($request, $discount->id));
        $validated['updated_by'] = $request->user()?->id;
        $discount->update($validated);

        return response()->json($discount->fresh()->load(self::EAGER));
    }

    public function destroy(int $id): JsonResponse
    {
        CustomerDiscount::findOrFail($id)->delete();

        return response()->json(null, 204);
    }

    private function rules(Request $request, ?int $id = null): array
    {
        // One discount row per (customer, supplier) pair.
        $uniquePair = Rule::unique('customer_discounts')
            ->where(fn ($q) => $q->where('supplier_id', $request->input('supplier_id')));
        if ($id) {
            $uniquePair->ignore($id);
        }

        return [
            'customer_id' => ['required', 'integer', 'exists:customers,id', $uniquePair],
            'supplier_id' => ['nullable', 'integer', 'exists:suppliers,id'],
            'supplier_name' => ['nullable', 'string', 'max:50'],
            'discount_1' => ['nullable', 'numeric'],
            'discount_2' => ['nullable', 'numeric'],
            'discount_3' => ['nullable', 'numeric'],
            'discount_4' => ['nullable', 'numeric'],
            'discount_5' => ['nullable', 'numeric'],
            'discount_additional' => ['nullable', 'numeric'],
            'discount_amount' => ['nullable', 'numeric', 'min:0'],
            'discount_tag' => ['nullable', 'string', 'max:10'],
            'funding_source' => ['nullable', 'string', 'max:20'],
            // Legacy "Discount Type": 1 = PERCENT, 2 = AMOUNT (a peso figure in discount_amount).
            'legacy_disc_code' => ['nullable', 'integer', 'in:1,2'],
            // "Tag/Untag Promo Discount": a dated agreement, applied only inside its window.
            'promo_tag' => ['nullable', 'integer', 'in:0,1'],
            'start_date' => ['nullable', 'date'],
            'end_date' => ['nullable', 'date', 'after_or_equal:start_date'],
        ];
    }
}
