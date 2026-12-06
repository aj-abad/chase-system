<?php

namespace App\Http\Controllers;

use App\Events\EntityChanged;
use App\Http\Controllers\Concerns\DiffsLineItems;
use App\Http\Controllers\Concerns\ResolvesConcurrentUpdate;
use App\Models\AuditTrail;
use App\Models\DocStatus;
use App\Models\StockAdjustment;
use App\Models\StockAdjustmentItem;
use App\Services\StockAdjustmentPdfService;
use App\Services\StockAdjustmentPostService;
use App\Services\StockAdjustmentUnpostService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\DB;

class StockAdjustmentController extends Controller
{
    use DiffsLineItems;
    use ResolvesConcurrentUpdate;

    private const ENDPOINT = 'stock-adjustments';

    /** Single source of truth for detail-payload eager loads. */
    public static function detailRelations(): array
    {
        return ['items', 'creator:id,name'];
    }

    private static function pdfResponse(string $content, int|string $id): Response
    {
        return response($content, 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => "inline; filename=\"SA-{$id}.pdf\"",
        ]);
    }

    /**
     * Build stock-adjustment line attributes from a payload. A stock adjustment
     * applies a SIGNED quantity (the qty itself carries the direction) to a
     * per-line location, so each line keeps its own `location`, `adjustment_type`
     * and `remarks`. Lines carry no pricing; the only running totals are quantity
     * (and an informational amount derived from any supplied price).
     *
     * @param  array<int, array<string, mixed>>  $items
     * @return array{0: array<int, array<string, mixed>>, 1: float, 2: float} [$lineData, $totalAmount, $totalQty]
     */
    private function buildLines(array $items): array
    {
        $lineData = [];
        $totalAmount = 0;
        $totalQty = 0;

        foreach ($items as $index => $lineInput) {
            $qty = (float) ($lineInput['qty'] ?? 0);
            $conversion = (float) ($lineInput['conversion'] ?? 1);
            $price = (float) ($lineInput['item_price'] ?? 0);
            $amount = round($qty * $conversion * $price, 2);

            $lineData[] = [
                'line_number' => $index + 1,
                'item_id' => $lineInput['item_id'] ?? null,
                'item_description' => $lineInput['item_description'] ?? null,
                'qty' => $qty,
                'uom' => $lineInput['uom'] ?? null,
                'conversion' => $conversion,
                'adjustment_type' => $lineInput['adjustment_type'] ?? null,
                'location' => $lineInput['location'] ?? null,
                'remarks' => $lineInput['remarks'] ?? null,
            ];

            $totalAmount += $amount;
            $totalQty += $qty;
        }

        return [$lineData, round($totalAmount, 2), $totalQty];
    }

    public function index(Request $request): JsonResponse
    {
        $query = StockAdjustment::query();

        if ($search = $request->input('search')) {
            $query->where(function ($q) use ($search) {
                $q->where('stock_adjustments.id', 'like', "%{$search}%")
                    ->orWhere('stock_adjustments.id', 'like', "%{$search}%");
            });
        }

        if ($request->filled('doc_status_id')) {
            $query->whereIn('doc_status_id', explode(',', $request->input('doc_status_id')));
        }
        if ($request->filled('date_from')) {
            $query->where('doc_date', '>=', $request->input('date_from'));
        }
        if ($request->filled('date_to')) {
            $query->where('doc_date', '<=', $request->input('date_to'));
        }

        $perPage = $request->input('per_page', 100);
        $sortBy = $request->input('sort_by', 'id');
        $sortDirection = $request->input('sort_direction', 'desc');
        $sortDirection = in_array($sortDirection, ['asc', 'desc']) ? $sortDirection : 'desc';
        $sortableColumns = ['id', 'doc_date', 'location'];

        if (in_array($sortBy, $sortableColumns)) {
            $query->orderByNullsLast($sortBy, $sortDirection);
        } else {
            $query->orderByNullsLast('id', $sortDirection);
        }

        return response()->json($query->paginate($perPage));
    }

    public function show(int $id): JsonResponse
    {
        $sa = StockAdjustment::with(['items'])->findOrFail($id);

        return response()->json($sa);
    }

    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate($this->headerRules());
        $request->validate($this->lineRules());

        $validated['doc_status_id'] = DocStatus::idFor('OPEN');
        $validated['created_by'] = $request->user()?->id;

        [$lineData, $totalAmount, $totalQty] = $this->buildLines($request->input('items'));

        $sa = DB::transaction(function () use ($validated, $lineData, $totalAmount, $totalQty) {
            $sa = StockAdjustment::create($validated);

            foreach ($lineData as $line) {
                $sa->items()->create($line);
            }

            $sa->update([
                'doc_amount' => $totalAmount,
                'doc_vat' => round($totalAmount - ($totalAmount / 1.12), 2),
                'doc_qty' => $totalQty,
            ]);

            return $sa;
        });

        return response()->json($sa->load('items'), 201);
    }

    public function update(Request $request, int $id): JsonResponse
    {
        $sa = StockAdjustment::findOrFail($id);
        if ($sa->doc_status_name !== 'OPEN') {
            return response()->json(['message' => 'Only OPEN stock adjustments can be edited.'], 422);
        }

        if ($conflict = $this->detectUpdateConflicts($request, $sa, array_keys($this->headerRules(true)))) {
            return $conflict;
        }

        $validated = $request->validate($this->headerRules(true));
        $validated['updated_by'] = $request->user()?->id;

        DB::transaction(function () use ($sa, $validated, $request) {
            if ($request->has('items')) {
                $request->validate($this->lineRules());

                [$lineData, $totalAmount, $totalQty] = $this->buildLines($request->input('items'));

                // Diff/upsert by item+uom+location+adjustment_type so per-line
                // edits are audited, ids stay stable, and the per-line location /
                // adjustment_type are preserved across the edit (see DiffsLineItems).
                $clientIds = array_map(fn ($l) => $l['id'] ?? null, $request->input('items'));
                $this->upsertLines(
                    $sa->items(),
                    $lineData,
                    $clientIds,
                    fn ($a) => ($a['item_id'] ?? '').'|'.($a['uom'] ?? '').'|'.($a['location'] ?? '').'|'.($a['adjustment_type'] ?? ''),
                );

                $validated['doc_amount'] = $totalAmount;
                $validated['doc_vat'] = round($totalAmount - ($totalAmount / 1.12), 2);
                $validated['doc_qty'] = $totalQty;
            }

            $sa->update($validated);
        });

        EntityChanged::dispatch(self::ENDPOINT, $sa->id, 'updated');

        return response()->json($sa->fresh()->load(self::detailRelations()));
    }

    public function post(int $id, Request $request): JsonResponse
    {
        $sa = StockAdjustment::findOrFail($id);

        try {
            $sa = StockAdjustmentPostService::post($sa, $request->user()?->id);
        } catch (\RuntimeException $e) {
            return response()->json(['message' => $e->getMessage()], 422);
        }

        $sa->logAuditAction('posted', ['doc_status' => 'OPEN'], ['doc_status' => 'POSTED']);

        EntityChanged::dispatch(self::ENDPOINT, $sa->id, 'posted');

        return response()->json($sa->load('items'));
    }

    public function unpost(int $id, Request $request): JsonResponse
    {
        $request->validate(['unposted_reason' => ['required', 'string', 'max:30']]);

        $sa = StockAdjustment::findOrFail($id);

        try {
            $sa = StockAdjustmentUnpostService::unpost($sa, $request->input('unposted_reason'), $request->user()?->id);
        } catch (\RuntimeException $e) {
            return response()->json(['message' => $e->getMessage()], 422);
        }

        EntityChanged::dispatch(self::ENDPOINT, $sa->id, 'unposted');

        return response()->json($sa->fresh()->load(self::detailRelations()));
    }

    public function print(int $id, Request $request): Response|JsonResponse
    {
        $sa = StockAdjustment::findOrFail($id);
        $status = $sa->doc_status_name;

        if (! in_array($status, ['POSTED', 'PRINTED'], true)) {
            return response()->json(['message' => 'Only POSTED stock adjustments can be printed.'], 422);
        }

        $action = $sa->lastAuditedAt('printed') ? 'reprinted' : 'printed';

        if ($status !== 'PRINTED') {
            $sa->update([
                'doc_status_id' => DocStatus::idFor('PRINTED'),
                'updated_by' => $request->user()?->id,
            ]);
            $sa->logAuditAction($action, ['doc_status' => $status], ['doc_status' => 'PRINTED']);
        } else {
            $sa->logAuditAction($action);
        }

        EntityChanged::dispatch(self::ENDPOINT, $sa->id, 'updated');

        return self::pdfResponse(StockAdjustmentPdfService::generate($sa->fresh()), $sa->id);
    }

    public function cancel(int $id, Request $request): JsonResponse
    {
        $request->validate(['cancelled_reason' => ['required', 'string', 'max:30']]);
        $sa = StockAdjustment::findOrFail($id);
        if ($sa->doc_status_name !== 'OPEN') {
            return response()->json(['message' => 'Only OPEN stock adjustments can be cancelled.'], 422);
        }
        $sa->update([
            'doc_status_id' => DocStatus::idFor('CANCELLED'),
            'cancelled_reason' => $request->input('cancelled_reason'),
            'updated_by' => $request->user()?->id,
        ]);

        $sa->logAuditAction(
            'cancelled',
            ['doc_status' => 'OPEN'],
            ['doc_status' => 'CANCELLED'],
            ['reason' => $request->input('cancelled_reason')],
        );

        EntityChanged::dispatch(self::ENDPOINT, $sa->id, 'cancelled');

        return response()->json($sa->fresh()->load('items'));
    }

    public function destroy(int $id): JsonResponse
    {
        $sa = StockAdjustment::findOrFail($id);
        if ($sa->doc_status_name !== 'OPEN') {
            return response()->json(['message' => 'Only OPEN stock adjustments can be deleted.'], 422);
        }
        $sa->delete();

        EntityChanged::dispatch(self::ENDPOINT, $sa->id, 'deleted');

        return response()->json(null, 204);
    }

    public function auditTrails(int $id): JsonResponse
    {
        $stockAdjustment = StockAdjustment::findOrFail($id);
        $stockAdjustment->load('creator:id,name,code');

        $columns = ['id', 'user_id', 'action', 'old_values', 'new_values', 'metadata', 'created_at', 'auditable_type', 'auditable_id'];

        $parentEvents = $stockAdjustment->auditTrails()->with('user:id,name')->get($columns);

        // Line-item audits live on the StockAdjustmentItem morph. Match surviving
        // lines by auditable_id (an `updated` event only snapshots the changed
        // columns — not the unchanged stock_adjustment_id — so a JSON lookup
        // alone misses edits), and deleted lines (whose id is gone) by the JSON
        // stock_adjustment_id that created/deleted snapshots carry.
        $itemIds = $stockAdjustment->items()->pluck('id');

        $itemEvents = AuditTrail::query()
            ->with('user:id,name')
            ->where('auditable_type', (new StockAdjustmentItem)->getMorphClass())
            ->where(function ($q) use ($id, $itemIds) {
                $q->whereIn('auditable_id', $itemIds)
                    ->orWhereRaw("(new_values->>'stock_adjustment_id')::int = ?", [$id])
                    ->orWhereRaw("(old_values->>'stock_adjustment_id')::int = ?", [$id]);
            })
            ->get($columns);

        $events = $parentEvents->concat($itemEvents)
            ->sortByDesc(fn ($e) => [$e->created_at->getTimestamp(), $e->id])
            ->values();

        return response()->json([
            'creator' => $stockAdjustment->creator,
            'created_at' => $stockAdjustment->created_at,
            'updated_at' => $stockAdjustment->updated_at,
            'events' => $events,
        ]);
    }

    private function headerRules(bool $isUpdate = false): array
    {
        return [
            'doc_date' => [$isUpdate ? 'sometimes' : 'required', 'date'],
            'location' => ['nullable', 'in:STOCKROOM,SELLING AREA,BAD ORDER'],
            'ref_no' => ['nullable', 'string', 'max:15'],
            'ref_date' => ['nullable', 'date'],
            'remarks' => ['nullable', 'string', 'max:100'],
        ];
    }

    /**
     * Line validation. qty is SIGNED (adjustments may be negative), so it is
     * `numeric` without a positivity floor. Per-line location / adjustment_type
     * are real line fields preserved through create + diff/upsert.
     */
    private function lineRules(): array
    {
        return [
            'items' => ['required', 'array', 'min:1'],
            'items.*.item_id' => ['nullable', 'integer'],
            'items.*.item_description' => ['nullable', 'string', 'max:35'],
            'items.*.qty' => ['required', 'numeric'],
            'items.*.uom' => ['nullable', 'string', 'max:6'],
            'items.*.conversion' => ['nullable', 'numeric', 'min:1'],
            'items.*.adjustment_type' => ['required', 'string', 'max:20'],
            'items.*.location' => ['nullable', 'in:STOCKROOM,SELLING AREA,BAD ORDER'],
            'items.*.remarks' => ['nullable', 'string', 'max:100'],
        ];
    }
}
