<?php

namespace App\Http\Controllers;

use App\Models\CustomerValueCard;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class CustomerValueCardController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $query = CustomerValueCard::with(['customer:id,code,name']);

        if ($search = $request->input('search')) {
            $query->where(function ($q) use ($search) {
                $q->where('card_number', 'ilike', "%{$search}%")
                    ->orWhereHas('customer', fn ($sq) => $sq->where('name', 'ilike', "%{$search}%")
                        ->orWhere('code', 'ilike', "%{$search}%"));
            });
        }

        if ($request->filled('status')) {
            $query->where('status', $request->input('status'));
        }
        if ($request->filled('customer_id')) {
            $query->whereIn('customer_id', explode(',', $request->input('customer_id')));
        }

        $perPage = $request->input('per_page', 100);
        $sortBy = $request->input('sort_by', 'id');
        $sortDirection = in_array($request->input('sort_direction'), ['asc', 'desc'])
            ? $request->input('sort_direction') : 'desc';

        $sortableColumns = ['id', 'card_number', 'enrolled_at', 'total_earned', 'total_claimed', 'status'];

        if (in_array($sortBy, $sortableColumns)) {
            $query->orderBy($sortBy, $sortDirection);
        } else {
            $query->orderBy('id', $sortDirection);
        }

        return response()->json($query->paginate($perPage));
    }

    public function show(int $id): JsonResponse
    {
        $card = CustomerValueCard::with(['customer:id,code,name'])->findOrFail($id);

        return response()->json($card);
    }

    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate($this->rules());
        $validated['created_by'] = $request->user()?->id;

        $card = CustomerValueCard::create($validated);

        return response()->json($card->load('customer:id,code,name'), 201);
    }

    public function update(Request $request, int $id): JsonResponse
    {
        $card = CustomerValueCard::findOrFail($id);

        $validated = $request->validate($this->rules($card->id));
        $validated['updated_by'] = $request->user()?->id;
        $card->update($validated);

        return response()->json($card->fresh()->load('customer:id,code,name'));
    }

    public function destroy(int $id): JsonResponse
    {
        $card = CustomerValueCard::findOrFail($id);
        $card->delete();

        return response()->json(null, 204);
    }

    private function rules(?int $cardId = null): array
    {
        $uniqueCustomer = 'unique:customer_value_cards,customer_id';
        if ($cardId) {
            $uniqueCustomer .= ",{$cardId}";
        }

        $uniqueCard = 'unique:customer_value_cards,card_number';
        if ($cardId) {
            $uniqueCard .= ",{$cardId}";
        }

        return [
            'customer_id' => ['required', 'integer', 'exists:customers,id', $uniqueCustomer],
            'card_number' => ['required', 'string', 'max:20', $uniqueCard],
            'status' => ['sometimes', 'string', 'in:active,inactive,expired'],
            'enrolled_at' => ['required', 'date'],
            'expires_at' => ['nullable', 'date'],
            'remarks' => ['nullable', 'string', 'max:100'],
        ];
    }
}
