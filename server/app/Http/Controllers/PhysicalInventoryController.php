<?php

namespace App\Http\Controllers;

use App\Events\EntityChanged;
use App\Http\Controllers\Concerns\DiffsLineItems;
use App\Http\Controllers\Concerns\ResolvesConcurrentUpdate;
use App\Models\AuditTrail;
use App\Models\DocStatus;
use App\Models\Item;
use App\Models\PhysicalInventory;
use App\Models\PhysicalInventoryItem;
use App\Services\PhysicalInventoryPdfService;
use App\Services\PhysicalInventoryPostService;
use App\Services\PhysicalInventoryUnpostService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\DB;

class PhysicalInventoryController extends Controller
{
    use DiffsLineItems;
    use ResolvesConcurrentUpdate;

    private const ENDPOINT = 'physical-inventories';

    /** Header location enum value -> the item stock column it snapshots/counts. */
    private const STOCK_COLUMN = [
        'STOCKROOM' => 'stock_stockroom',
        'SELLING AREA' => 'stock_selling_area',
        'BAD ORDER' => 'stock_bad_order',
    ];

    /** Single source of truth for detail-payload eager loads. */
    public static function detailRelations(): array
    {
        return ['items', 'supplier:id,name,code', 'creator:id,name'];
    }

    private static function pdfResponse(string $content, int|string $id): Response
    {
        return response($content, 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => "inline; filename=\"PI-{$id}.pdf\"",
        ]);
    }

    /**
     * Build physical-inventory line attributes from a payload.
     *
     * A physical inventory carries point-in-time snapshots — `system_qty` (the
     * pre-count on-hand) and `variance` — that must survive an edit. This builder
     * therefore only emits `system_qty`/`variance` when the caller asks for them
     * (create), and omits them otherwise (update) so the stored snapshots are
     * preserved by {@see DiffsLineItems::upsertLines()}. The authoritative
     * variance is (re)computed at post time by the post service.
     *
     * @param  array<int, array<string, mixed>>  $items
     * @param  bool  $snapshotSystemQty  capture system_qty from live stock when absent (create only)
     * @return array<int, array<string, mixed>>
     */
    private function buildLines(array $items, ?string $headerLocation, bool $snapshotSystemQty): array
    {
        $stockField = self::STOCK_COLUMN[strtoupper(trim($headerLocation ?? ''))] ?? 'stock_selling_area';

        $lineData = [];

        foreach ($items as $index => $lineInput) {
            $line = [
                'line_number' => $index + 1,
                'item_id' => $lineInput['item_id'] ?? null,
                'item_description' => $lineInput['item_description'] ?? null,
                'counted_qty' => (float) ($lineInput['counted_qty'] ?? 0),
                'uom' => $lineInput['uom'] ?? null,
                'conversion' => $lineInput['conversion'] ?? 1,
                'count_uom' => $lineInput['count_uom'] ?? null,
                'count_conversion' => $lineInput['count_conversion'] ?? null,
                'final_count' => $lineInput['final_count'] ?? null,
                'unit_cost' => $lineInput['unit_cost'] ?? null,
                'unit_price' => $lineInput['unit_price'] ?? null,
                'supplier_id' => $lineInput['supplier_id'] ?? null,
            ];

            // Snapshot/preserve system_qty only when requested (create). On update
            // we leave the column out entirely so the stored snapshot is untouched.
            if ($snapshotSystemQty) {
                $systemQty = $lineInput['system_qty'] ?? null;
                if ($systemQty === null && ! empty($lineInput['item_id'])) {
                    $item = Item::find($lineInput['item_id']);
                    if ($item) {
                        $systemQty = (float) ($item->{$stockField} ?? 0);
                    }
                }
                $line['system_qty'] = $systemQty;
                $line['variance'] = $systemQty !== null
                    ? (float) $line['counted_qty'] - (float) $systemQty
                    : null;
            }

            $lineData[] = $line;
        }

        return $lineData;
    }

    public function index(Request $request): JsonResponse
    {
        $query = PhysicalInventory::with(['supplier:id,name,code']);

        if ($search = $request->input('search')) {
            $query->where(function ($q) use ($search) {
                $q->where('physical_inventories.id', 'like', "%{$search}%")
                    ->orWhere('physical_inventories.id', 'like', "%{$search}%")
                    ->orWhereHas('supplier', fn ($sq) => $sq->where('name', 'like', "%{$search}%"));
            });
        }

        if ($request->filled('doc_status_id')) {
            $query->whereIn('doc_status_id', explode(',', $request->input('doc_status_id')));
        }
        if ($request->filled('supplier_id')) {
            $query->whereIn('supplier_id', explode(',', $request->input('supplier_id')));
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
        $sortableColumns = ['id', 'doc_date'];

        if (in_array($sortBy, $sortableColumns)) {
            $query->orderByNullsLast($sortBy, $sortDirection);
        } else {
            $query->orderByNullsLast('id', $sortDirection);
        }

        return response()->json($query->paginate($perPage));
    }

    public function show(int $id): JsonResponse
    {
        $pi = PhysicalInventory::with(['items', 'supplier:id,name,code'])->findOrFail($id);

        return response()->json($pi);
    }

    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate($this->headerRules());
        $request->validate([
            'items' => ['required', 'array', 'min:1'],
            'items.*.item_id' => ['nullable', 'integer'],
            'items.*.item_description' => ['nullable', 'string', 'max:35'],
            'items.*.system_qty' => ['nullable', 'numeric'],
            'items.*.counted_qty' => ['required', 'numeric', 'min:0'],
            'items.*.uom' => ['nullable', 'string', 'max:6'],
            'items.*.conversion' => ['nullable', 'numeric', 'min:1'],
            'items.*.count_uom' => ['nullable', 'string', 'max:6'],
            'items.*.count_conversion' => ['nullable', 'numeric'],
            'items.*.final_count' => ['nullable', 'numeric'],
            'items.*.unit_cost' => ['nullable', 'numeric'],
            'items.*.unit_price' => ['nullable', 'numeric'],
            'items.*.supplier_id' => ['nullable', 'integer', 'exists:suppliers,id'],
        ]);

        $validated['doc_status_id'] = DocStatus::idFor('OPEN');
        $validated['created_by'] = $request->user()?->id;

        $lineData = $this->buildLines($request->input('items'), $validated['location'] ?? null, true);

        $pi = DB::transaction(function () use ($validated, $lineData) {
            $pi = PhysicalInventory::create($validated);

            foreach ($lineData as $line) {
                $pi->items()->create($line);
            }

            return $pi;
        });

        return response()->json($pi->load('items'), 201);
    }

    public function update(Request $request, int $id): JsonResponse
    {
        $pi = PhysicalInventory::findOrFail($id);
        if ($pi->doc_status_name !== 'OPEN') {
            return response()->json(['message' => 'Only OPEN physical inventories can be edited.'], 422);
        }

        if ($conflict = $this->detectUpdateConflicts($request, $pi, array_keys($this->headerRules(true)))) {
            return $conflict;
        }

        $validated = $request->validate($this->headerRules(true));
        $validated['updated_by'] = $request->user()?->id;

        DB::transaction(function () use ($pi, $validated, $request) {
            if ($request->has('items')) {
                $request->validate([
                    'items' => ['array', 'min:1'],
                    'items.*.counted_qty' => ['required', 'numeric', 'min:0'],
                ]);

                // snapshotSystemQty:false — system_qty/variance are point-in-time
                // and stay untouched on an OPEN edit (only counted/final/cost/price
                // are user-editable). Diff/upsert by item+uom so per-line edits are
                // audited and ids stay stable (see DiffsLineItems).
                $lineData = $this->buildLines(
                    $request->input('items'),
                    $validated['location'] ?? $pi->location,
                    false,
                );

                $clientIds = array_map(fn ($l) => $l['id'] ?? null, $request->input('items'));
                $this->upsertLines(
                    $pi->items(),
                    $lineData,
                    $clientIds,
                    fn ($a) => ($a['item_id'] ?? '').'|'.($a['uom'] ?? ''),
                );
            }

            $pi->update($validated);
        });

        EntityChanged::dispatch(self::ENDPOINT, $pi->id, 'updated');

        return response()->json($pi->fresh()->load(self::detailRelations()));
    }

    public function post(int $id, Request $request): JsonResponse
    {
        $pi = PhysicalInventory::findOrFail($id);

        try {
            $pi = PhysicalInventoryPostService::post($pi, $request->user()?->id);
        } catch (\RuntimeException $e) {
            return response()->json(['message' => $e->getMessage()], 422);
        }

        $pi->logAuditAction('posted', ['doc_status' => 'OPEN'], ['doc_status' => 'POSTED']);

        EntityChanged::dispatch(self::ENDPOINT, $pi->id, 'posted');

        return response()->json($pi->load('items'));
    }

    public function unpost(int $id, Request $request): JsonResponse
    {
        $request->validate(['unposted_reason' => ['required', 'string', 'max:30']]);

        $pi = PhysicalInventory::findOrFail($id);

        try {
            $pi = PhysicalInventoryUnpostService::unpost($pi, $request->input('unposted_reason'), $request->user()?->id);
        } catch (\RuntimeException $e) {
            return response()->json(['message' => $e->getMessage()], 422);
        }

        EntityChanged::dispatch(self::ENDPOINT, $pi->id, 'unposted');

        return response()->json($pi->fresh()->load(self::detailRelations()));
    }

    public function print(int $id, Request $request): Response|JsonResponse
    {
        $pi = PhysicalInventory::findOrFail($id);
        $status = $pi->doc_status_name;

        if (! in_array($status, ['POSTED', 'PRINTED'], true)) {
            return response()->json(['message' => 'Only POSTED physical inventories can be printed.'], 422);
        }

        $action = $pi->lastAuditedAt('printed') ? 'reprinted' : 'printed';

        if ($status !== 'PRINTED') {
            $pi->update([
                'doc_status_id' => DocStatus::idFor('PRINTED'),
                'updated_by' => $request->user()?->id,
            ]);
            $pi->logAuditAction($action, ['doc_status' => $status], ['doc_status' => 'PRINTED']);
        } else {
            $pi->logAuditAction($action);
        }

        EntityChanged::dispatch(self::ENDPOINT, $pi->id, 'updated');

        return self::pdfResponse(PhysicalInventoryPdfService::generate($pi->fresh()->load('supplier:id,name,code')), $pi->id);
    }

    public function cancel(int $id, Request $request): JsonResponse
    {
        $request->validate(['cancelled_reason' => ['required', 'string', 'max:30']]);
        $pi = PhysicalInventory::findOrFail($id);
        if ($pi->doc_status_name !== 'OPEN') {
            return response()->json(['message' => 'Only OPEN physical inventories can be cancelled.'], 422);
        }
        $pi->update([
            'doc_status_id' => DocStatus::idFor('CANCELLED'),
            'cancelled_reason' => $request->input('cancelled_reason'),
            'updated_by' => $request->user()?->id,
        ]);

        $pi->logAuditAction(
            'cancelled',
            ['doc_status' => 'OPEN'],
            ['doc_status' => 'CANCELLED'],
            ['reason' => $request->input('cancelled_reason')],
        );

        EntityChanged::dispatch(self::ENDPOINT, $pi->id, 'cancelled');

        return response()->json($pi->fresh()->load('items'));
    }

    public function destroy(int $id): JsonResponse
    {
        $pi = PhysicalInventory::findOrFail($id);
        if ($pi->doc_status_name !== 'OPEN') {
            return response()->json(['message' => 'Only OPEN physical inventories can be deleted.'], 422);
        }
        $pi->delete();

        EntityChanged::dispatch(self::ENDPOINT, $pi->id, 'deleted');

        return response()->json(null, 204);
    }

    public function auditTrails(int $id): JsonResponse
    {
        $physicalInventory = PhysicalInventory::findOrFail($id);
        $physicalInventory->load('creator:id,name,code');

        $columns = ['id', 'user_id', 'action', 'old_values', 'new_values', 'metadata', 'created_at', 'auditable_type', 'auditable_id'];

        $parentEvents = $physicalInventory->auditTrails()->with('user:id,name')->get($columns);

        // Line-item audits live on the PhysicalInventoryItem morph. Match surviving
        // lines by auditable_id (an `updated` event only snapshots the changed
        // columns — not the unchanged physical_inventory_id — so a JSON lookup
        // alone misses edits), and deleted lines (whose id is gone) by the JSON
        // physical_inventory_id that created/deleted snapshots carry.
        $itemIds = $physicalInventory->items()->pluck('id');

        $itemEvents = AuditTrail::query()
            ->with('user:id,name')
            ->where('auditable_type', (new PhysicalInventoryItem)->getMorphClass())
            ->where(function ($q) use ($id, $itemIds) {
                $q->whereIn('auditable_id', $itemIds)
                    ->orWhereRaw("(new_values->>'physical_inventory_id')::int = ?", [$id])
                    ->orWhereRaw("(old_values->>'physical_inventory_id')::int = ?", [$id]);
            })
            ->get($columns);

        $events = $parentEvents->concat($itemEvents)
            ->sortByDesc(fn ($e) => [$e->created_at->getTimestamp(), $e->id])
            ->values();

        return response()->json([
            'creator' => $physicalInventory->creator,
            'created_at' => $physicalInventory->created_at,
            'updated_at' => $physicalInventory->updated_at,
            'events' => $events,
        ]);
    }

    private function headerRules(bool $isUpdate = false): array
    {
        return [
            'doc_date' => [$isUpdate ? 'sometimes' : 'required', 'date'],
            'location' => ['nullable', 'in:STOCKROOM,SELLING AREA,BAD ORDER'],
            'supplier_id' => ['nullable', 'integer', 'exists:suppliers,id'],
            'department' => ['nullable', 'integer'],
            'remarks' => ['nullable', 'string', 'max:100'],
        ];
    }
}
