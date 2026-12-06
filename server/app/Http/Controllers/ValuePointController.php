<?php

namespace App\Http\Controllers;

use App\Models\DocStatus;
use App\Models\ValuePoint;
use App\Services\ValuePointPostService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class ValuePointController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $query = ValuePoint::with(['customerValueCard.customer:id,code,name']);

        if ($search = $request->input('search')) {
            $query->where(function ($q) use ($search) {
                $q->where('value_points.id', 'like', "%{$search}%")
                    ->orWhereHas('customerValueCard.customer', fn ($sq) => $sq->where('name', 'ilike', "%{$search}%"));
            });
        }

        if ($request->filled('doc_status_id')) {
            $query->whereIn('doc_status_id', explode(',', $request->input('doc_status_id')));
        }
        if ($request->filled('type')) {
            $query->where('type', $request->input('type'));
        }
        if ($request->filled('customer_value_card_id')) {
            $query->whereIn('customer_value_card_id', explode(',', $request->input('customer_value_card_id')));
        }
        if ($request->filled('date_from')) {
            $query->where('doc_date', '>=', $request->input('date_from'));
        }
        if ($request->filled('date_to')) {
            $query->where('doc_date', '<=', $request->input('date_to'));
        }

        $perPage = $request->input('per_page', 100);
        $sortBy = $request->input('sort_by', 'id');
        $sortDirection = in_array($request->input('sort_direction'), ['asc', 'desc'])
            ? $request->input('sort_direction') : 'desc';

        $sortableColumns = ['id', 'doc_date', 'total_points', 'type'];

        if (in_array($sortBy, $sortableColumns)) {
            $query->orderByNullsLast($sortBy, $sortDirection);
        } else {
            $query->orderByNullsLast('id', $sortDirection);
        }

        return response()->json($query->paginate($perPage));
    }

    public function show(int $id): JsonResponse
    {
        $vp = ValuePoint::with(['items', 'customerValueCard.customer:id,code,name'])
            ->findOrFail($id);

        return response()->json($vp);
    }

    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate($this->headerRules());
        $request->validate([
            'items' => ['required', 'array', 'min:1'],
            'items.*.points' => ['required', 'numeric', 'gt:0'],
            'items.*.base_amount' => ['nullable', 'numeric', 'min:0'],
            'items.*.point_rate' => ['nullable', 'numeric', 'min:0'],
            'items.*.remarks' => ['nullable', 'string', 'max:100'],
        ]);

        $validated['doc_status_id'] = DocStatus::idFor('OPEN');
        $validated['created_by'] = $request->user()?->id;

        $vp = DB::transaction(function () use ($validated, $request) {
            $vp = ValuePoint::create($validated);

            $totalPoints = 0;
            $totalBase = 0;

            foreach ($request->input('items') as $index => $lineInput) {
                $points = (float) ($lineInput['points'] ?? 0);
                $baseAmount = (float) ($lineInput['base_amount'] ?? 0);

                $vp->items()->create([
                    'line_number' => $index + 1,
                    'points' => $points,
                    'base_amount' => $lineInput['base_amount'] ?? null,
                    'point_rate' => $lineInput['point_rate'] ?? null,
                    'remarks' => $lineInput['remarks'] ?? null,
                ]);

                $totalPoints += $points;
                $totalBase += $baseAmount;
            }

            $vp->update([
                'total_points' => round($totalPoints, 2),
                'total_base_amount' => $totalBase > 0 ? round($totalBase, 2) : null,
            ]);

            return $vp;
        });

        return response()->json($vp->load('items'), 201);
    }

    public function update(Request $request, int $id): JsonResponse
    {
        $vp = ValuePoint::findOrFail($id);
        if ($vp->doc_status_name !== 'OPEN') {
            return response()->json(['message' => 'Only OPEN value point transactions can be edited.'], 422);
        }

        $validated = $request->validate($this->headerRules(true));
        $validated['updated_by'] = $request->user()?->id;
        $vp->update($validated);

        return response()->json($vp->fresh()->load('items'));
    }

    public function destroy(int $id): JsonResponse
    {
        $vp = ValuePoint::findOrFail($id);
        if ($vp->doc_status_name !== 'OPEN') {
            return response()->json(['message' => 'Only OPEN value point transactions can be deleted.'], 422);
        }
        $vp->delete();

        return response()->json(null, 204);
    }

    public function post(int $id, Request $request): JsonResponse
    {
        $vp = ValuePoint::findOrFail($id);
        try {
            $vp = ValuePointPostService::post($vp, $request->user()?->id);
        } catch (\RuntimeException $e) {
            return response()->json(['message' => $e->getMessage()], 422);
        }

        return response()->json($vp->load('items'));
    }

    public function cancel(int $id, Request $request): JsonResponse
    {
        $vp = ValuePoint::findOrFail($id);
        try {
            $vp = ValuePointPostService::cancel($vp, $request->user()?->id);
        } catch (\RuntimeException $e) {
            return response()->json(['message' => $e->getMessage()], 422);
        }

        return response()->json($vp->load('items'));
    }

    private function headerRules(bool $isUpdate = false): array
    {
        return [
            'customer_value_card_id' => [$isUpdate ? 'sometimes' : 'required', 'integer', 'exists:customer_value_cards,id'],
            'type' => [$isUpdate ? 'sometimes' : 'required', 'string', 'in:earn,redeem'],
            'doc_date' => [$isUpdate ? 'sometimes' : 'required', 'date'],
            'reference_type' => ['nullable', 'string', 'max:30'],
            'reference_id' => ['nullable', 'integer'],
            'remarks' => ['nullable', 'string', 'max:100'],
        ];
    }
}
