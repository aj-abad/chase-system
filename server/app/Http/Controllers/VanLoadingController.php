<?php

namespace App\Http\Controllers;

use App\Events\EntityChanged;
use App\Http\Controllers\Concerns\DiffsLineItems;
use App\Http\Controllers\Concerns\ResolvesConcurrentUpdate;
use App\Models\AuditTrail;
use App\Models\Item;
use App\Models\VanLoading;
use App\Models\VanLoadingLine;
use App\Services\VanLoadingPdfService;
use App\Services\VanLoadingPostService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\DB;

class VanLoadingController extends Controller
{
    use DiffsLineItems;
    use ResolvesConcurrentUpdate;

    public function index(Request $request): JsonResponse
    {
        $query = VanLoading::with(['salesman:id,name,code']);

        if ($search = $request->input('search')) {
            $query->where(function ($q) use ($search) {
                $q->where('van_loadings.id', 'like', "%{$search}%")
                    ->orWhereHas('salesman', fn ($sq) => $sq->where('name', 'ilike', "%{$search}%"));
            });
        }

        if ($request->filled('status')) {
            $query->whereIn('status', explode(',', $request->input('status')));
        }
        // Scan-picker filter: the loads still being checked. Legacy scanned a
        // van document once it was committed (TSM055: TSIXV1:DOCSTAT =
        // 'POSTED'); here the equivalent moment is before release() moves the
        // stock — the crew scans what goes onto the truck, and the first scan
        // moves OPEN to LOADING. See scan().
        if ($request->boolean('scannable')) {
            $query->whereIn('status', self::SCANNABLE_STATUSES)->whereHas('lines');
        }
        if ($request->filled('salesman_id')) {
            $query->whereIn('salesman_id', explode(',', $request->input('salesman_id')));
        }
        if ($request->filled('date_from')) {
            $query->where('delivery_date', '>=', $request->input('date_from'));
        }
        if ($request->filled('date_to')) {
            $query->where('delivery_date', '<=', $request->input('date_to'));
        }

        $perPage = $request->input('per_page', 100);
        $sortBy = $request->input('sort_by', 'id');
        $sortDirection = $request->input('sort_direction', 'desc');
        $sortDirection = in_array($sortDirection, ['asc', 'desc']) ? $sortDirection : 'desc';

        $sortableColumns = ['id', 'delivery_date', 'loaded_value', 'sold_value', 'status'];
        $relationSorts = [
            'salesman_id' => ['salesmen', 'salesman_id', 'name'],
        ];

        if (isset($relationSorts[$sortBy])) {
            [$table, $foreignKey, $relColumn] = $relationSorts[$sortBy];
            $query->leftJoin($table, "van_loadings.{$foreignKey}", '=', "{$table}.id")
                ->orderByRaw("{$table}.{$relColumn} {$sortDirection} nulls last")
                ->select('van_loadings.*');
        } elseif (in_array($sortBy, $sortableColumns)) {
            $query->orderByNullsLast($sortBy, $sortDirection);
        } else {
            $query->orderByNullsLast('id', $sortDirection);
        }

        return response()->json($query->paginate($perPage));
    }

    public function show(int $id): JsonResponse
    {
        $vl = VanLoading::with(self::detailRelations())->findOrFail($id);

        return response()->json($vl);
    }

    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate($this->headerRules());
        $request->validate($this->lineRules());

        $validated['status'] = 'OPEN';
        $validated['created_by'] = $request->user()?->id;

        $vl = DB::transaction(function () use ($validated, $request) {
            $vl = VanLoading::create($validated);
            $headerLocation = $validated['location'] ?? 'STOCKROOM';

            foreach ($request->input('items') as $index => $lineInput) {
                $vl->lines()->create($this->lineAttributes($lineInput, $index, $headerLocation));
            }

            $vl->update(['sold_qty' => 0, 'sold_value' => 0]);
            $this->recomputeLoadedTotals($vl);

            return $vl;
        });

        EntityChanged::dispatch('van-loadings', $vl->id, 'created');

        return response()->json($vl->load(self::detailRelations()), 201);
    }

    public function update(Request $request, int $id): JsonResponse
    {
        $vl = VanLoading::findOrFail($id);

        if (! in_array($vl->status, ['OPEN', 'LOADING'])) {
            return response()->json(['message' => 'Only OPEN or LOADING van loadings can be edited.'], 422);
        }

        if ($conflict = $this->detectUpdateConflicts($request, $vl, array_keys($this->headerRules(true)), ['lines'])) {
            return $conflict;
        }

        $validated = $request->validate($this->headerRules(true));
        if ($request->has('items')) {
            $request->validate($this->lineRules());
        }
        $validated['updated_by'] = $request->user()?->id;

        DB::transaction(function () use ($vl, $validated, $request) {
            $headerLocation = $validated['location'] ?? $vl->location ?? 'STOCKROOM';

            if ($request->has('items')) {
                $rows = [];
                $clientIds = [];
                foreach ($request->input('items') as $index => $lineInput) {
                    $rows[] = $this->lineAttributes($lineInput, $index, $headerLocation);
                    $clientIds[] = $lineInput['id'] ?? null;
                }

                // Diff/upsert against item_id|uom so an edit reuses stable line
                // ids (audit-friendly) instead of wipe-and-reinsert.
                $this->upsertLines(
                    $vl->lines(),
                    $rows,
                    $clientIds,
                    fn (array $attrs) => ($attrs['item_id'] ?? 'null').'|'.($attrs['uom'] ?? ''),
                );
            }

            $vl->update($validated);

            if ($request->has('items')) {
                $this->recomputeLoadedTotals($vl);
            }
        });

        return response()->json($vl->fresh()->load(self::detailRelations()));
    }

    /**
     * The statuses in which a van loading accepts scans: while it is being
     * assembled and loaded, before release() takes the stock out. A load that
     * was never scanned (still OPEN) releases as it always did; one the crew
     * scanned (LOADING) must foot first — see release().
     */
    private const SCANNABLE_STATUSES = ['OPEN', 'LOADING'];

    /**
     * Load check, the legacy TSM055 van scan: each beep counts one entered
     * unit of the line whose item and UOM the barcode names (the piece
     * barcode a piece, the case barcode a case), and the first beep moves the
     * document from OPEN to LOADING. Over-scans are recorded and flagged, not
     * refused — the picklist scan does the same, and clearMisscans() is the
     * supervisor's way back.
     */
    public function scan(int $id, Request $request): JsonResponse
    {
        $request->validate([
            'barcode' => ['required', 'string'],
            'qty' => ['nullable', 'numeric', 'gt:0'],
        ]);

        $vl = VanLoading::findOrFail($id);

        if (! in_array($vl->status, self::SCANNABLE_STATUSES, true)) {
            return response()->json(['message' => 'Only OPEN or LOADING van loadings can be scanned.'], 422);
        }

        $barcode = $request->input('barcode');
        $scanQty = (float) $request->input('qty', 1);

        $item = Item::where('piece_barcode', $barcode)
            ->orWhere('case_barcode', $barcode)
            ->orWhere('whole_barcode', $barcode)
            ->first();

        if (! $item) {
            return response()->json(['message' => 'No item found for barcode.'], 404);
        }

        $uom = $item->piece_barcode === $barcode ? 'PC' : ($item->case_barcode === $barcode ? 'CS' : 'WH');

        $line = $vl->lines()->where('item_id', $item->id)->where('uom', $uom)->first();
        if (! $line) {
            return response()->json([
                'message' => "Item '{$item->description}' ({$uom}) is not on this van loading.",
            ], 422);
        }

        $previousQty = (float) $line->scanned_qty;

        DB::transaction(function () use ($vl, $line, $scanQty, $request) {
            // The line's own audit trail records each beep (scanned_qty old ->
            // new via HasAuditTrail); the header logs only the state change.
            $line->increment('scanned_qty', $scanQty);

            if ($vl->status === 'OPEN') {
                $vl->update(['status' => 'LOADING', 'updated_by' => $request->user()?->id]);
                $vl->logAuditAction('loading', ['status' => 'OPEN'], ['status' => 'LOADING']);
            }
        });
        $line->refresh();

        $scannedQty = (float) $line->scanned_qty;
        $loadedQty = (float) $line->qty;

        $warning = null;
        if ($scannedQty > $loadedQty) {
            $warning = "Scanned qty ({$line->scanned_qty}) exceeds loaded qty ({$line->qty}).";
            if ($previousQty <= $loadedQty) {
                $vl->logAuditAction('overscanned', ['scanned_qty' => $previousQty], ['scanned_qty' => $scannedQty], [
                    'line_id' => $line->id, 'item_id' => $line->item_id, 'uom' => $uom, 'loaded_qty' => $loadedQty,
                ]);
            }
        }

        EntityChanged::dispatch('van-loadings', $vl->id, 'scanned');

        return response()->json([
            'scan_item' => self::scanItem($line->load('item:id,code,description,short_description,supplier_id')),
            'warning' => $warning,
        ]);
    }

    /**
     * Cap every over-scanned line back to its loaded quantity — the
     * discrepancy goes, the line stays fully checked, and the device's scan
     * gate reopens on the broadcast.
     */
    public function clearMisscans(int $id, Request $request): JsonResponse
    {
        $vl = VanLoading::findOrFail($id);

        if (! in_array($vl->status, self::SCANNABLE_STATUSES, true)) {
            return response()->json(['message' => 'Only OPEN or LOADING van loadings can be corrected.'], 422);
        }

        $overScanned = $vl->lines()->whereColumn('scanned_qty', '>', 'qty')->get();
        if ($overScanned->isEmpty()) {
            return response()->json(['message' => 'No misscanned items to clear.'], 422);
        }

        DB::transaction(function () use ($vl, $overScanned, $request) {
            foreach ($overScanned as $line) {
                $line->update(['scanned_qty' => $line->qty]);
            }
            $vl->logAuditAction(
                'misscans_cleared',
                ['over_scanned_line_ids' => $overScanned->pluck('id')->all()],
                ['cleared_count' => $overScanned->count()],
                ['cleared_by' => $request->user()?->id],
            );
        });

        EntityChanged::dispatch('van-loadings', $vl->id, 'misscans_cleared');

        return response()->json($vl->fresh()->load(self::detailRelations()));
    }

    /** A line in the shape the shared scan page reads (ordered = loaded). */
    private static function scanItem(VanLoadingLine $line): array
    {
        return [
            'id' => $line->id,
            'item_id' => $line->item_id,
            'item_description' => $line->item_description,
            'uom' => $line->uom,
            'ordered_qty' => (float) $line->qty,
            'scanned_qty' => (float) $line->scanned_qty,
            'item' => $line->item,
        ];
    }

    public function release(int $id, Request $request): JsonResponse
    {
        $vl = VanLoading::findOrFail($id);
        $fromStatus = $vl->status;

        // A load the crew scanned must foot before the stock leaves: an
        // over-scan is cleared by a supervisor, a short line is either scanned
        // out or its quantity edited down to what is actually on the truck.
        // A load nobody scanned (still OPEN) releases as it always did.
        if ($vl->status === 'LOADING') {
            $over = $vl->lines()->whereColumn('scanned_qty', '>', 'qty')->count();
            $short = $vl->lines()->whereColumn('scanned_qty', '<', 'qty')->count();
            if ($over > 0) {
                return response()->json(['message' => "{$over} line(s) are over-scanned. Clear the misscans before releasing."], 422);
            }
            if ($short > 0) {
                return response()->json(['message' => "{$short} line(s) are short of their loaded quantity. Scan the rest, or edit the quantity down to what is on the truck."], 422);
            }
        }

        try {
            $vl = VanLoadingPostService::release($vl, $request->user()?->id);
        } catch (\RuntimeException $e) {
            return response()->json(['message' => $e->getMessage()], 422);
        }

        $vl->logAuditAction('released', ['status' => $fromStatus], ['status' => 'RELEASED']);
        EntityChanged::dispatch('van-loadings', $vl->id, 'updated');

        return response()->json($vl->fresh()->load(self::detailRelations()));
    }

    public function recordReturns(int $id, Request $request): JsonResponse
    {
        $request->validate([
            'returns' => ['required', 'array', 'min:1'],
            'returns.*.item_id' => ['required', 'integer'],
            'returns.*.in_qty' => ['required', 'numeric', 'min:0'],
        ]);

        $vl = VanLoading::findOrFail($id);

        try {
            $vl = VanLoadingPostService::recordReturns($vl, $request->input('returns'), $request->user()?->id);
        } catch (\RuntimeException $e) {
            return response()->json(['message' => $e->getMessage()], 422);
        }

        $vl->logAuditAction('returns_recorded', [], ['sold_value' => $vl->sold_value]);
        EntityChanged::dispatch('van-loadings', $vl->id, 'updated');

        return response()->json($vl->fresh()->load(self::detailRelations()));
    }

    public function post(int $id, Request $request): JsonResponse
    {
        $vl = VanLoading::findOrFail($id);
        $fromStatus = $vl->status;

        try {
            $vl = VanLoadingPostService::post($vl, $request->user()?->id);
        } catch (\RuntimeException $e) {
            return response()->json(['message' => $e->getMessage()], 422);
        }

        $vl->logAuditAction('posted', ['status' => $fromStatus], ['status' => 'POSTED']);
        EntityChanged::dispatch('van-loadings', $vl->id, 'updated');

        return response()->json($vl->fresh()->load(self::detailRelations()));
    }

    public function unpost(int $id, Request $request): JsonResponse
    {
        $request->validate(['unposted_reason' => ['required', 'string', 'max:30']]);

        $vl = VanLoading::findOrFail($id);

        if ($vl->status !== 'POSTED') {
            return response()->json(['message' => 'Only POSTED van loadings can be unposted.'], 422);
        }

        // TODO(rbac): gate on unpost permission bit when RBAC enforcement ships.

        // Post is a status-only finalize (stock already moved at release/returns),
        // so unpost reverses it to RELEASED — returns can be re-recorded and the
        // van re-posted. The release stock-out is reversed separately if needed.
        DB::transaction(function () use ($vl, $request) {
            $vl->update([
                'status' => 'RELEASED',
                'posted_by_id' => null,
                'posted_at' => null,
                'updated_by' => $request->user()?->id,
            ]);

            $vl->logAuditAction(
                'unposted',
                ['status' => 'POSTED'],
                ['status' => 'RELEASED'],
                ['reason' => $request->input('unposted_reason')],
            );
        });

        EntityChanged::dispatch('van-loadings', $vl->id, 'updated');

        return response()->json($vl->fresh()->load(self::detailRelations()));
    }

    public function cancel(int $id, Request $request): JsonResponse
    {
        $request->validate(['cancelled_reason' => ['required', 'string', 'max:30']]);

        $vl = VanLoading::findOrFail($id);

        if (! in_array($vl->status, ['OPEN', 'LOADING'])) {
            return response()->json(['message' => 'Only OPEN or LOADING van loadings can be cancelled. Unpost first if RELEASED or POSTED.'], 422);
        }

        $fromStatus = $vl->status;

        $vl->update([
            'status' => 'CANCELLED',
            'cancelled_reason' => $request->input('cancelled_reason'),
            'updated_by' => $request->user()?->id,
        ]);

        $vl->logAuditAction(
            'cancelled',
            ['status' => $fromStatus],
            ['status' => 'CANCELLED'],
            ['reason' => $request->input('cancelled_reason')],
        );

        EntityChanged::dispatch('van-loadings', $vl->id, 'updated');

        return response()->json($vl->fresh()->load(self::detailRelations()));
    }

    public function destroy(int $id): JsonResponse
    {
        $vl = VanLoading::findOrFail($id);

        if ($vl->status !== 'OPEN') {
            return response()->json(['message' => 'Only OPEN van loadings can be deleted.'], 422);
        }

        $vl->delete();

        return response()->json(null, 204);
    }

    public function print(int $id, Request $request): Response|JsonResponse
    {
        $vl = VanLoading::findOrFail($id);

        if ($vl->status === 'CANCELLED') {
            return response()->json(['message' => 'A cancelled van loading cannot be printed.'], 422);
        }

        $action = $vl->lastAuditedAt('printed') ? 'reprinted' : 'printed';
        $vl->logAuditAction($action);
        EntityChanged::dispatch('van-loadings', $vl->id, 'updated');

        $content = VanLoadingPdfService::generate($vl->load(self::detailRelations()));

        return response($content, 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => "inline; filename=\"VL-{$vl->id}.pdf\"",
        ]);
    }

    /**
     * Audit history — creator + timestamps + full event trail (header +
     * VanLoadingLine morph events). Separated from show() so the detail payload
     * stays lean; the UI fetches it lazily for the audit-log section.
     */
    public function auditTrails(int $id): JsonResponse
    {
        $vl = VanLoading::findOrFail($id);
        $vl->load('creator:id,name,code');

        $columns = ['id', 'user_id', 'action', 'old_values', 'new_values', 'metadata', 'created_at', 'auditable_type', 'auditable_id'];

        $parentEvents = $vl->auditTrails()
            ->with('user:id,name')
            ->get($columns);

        // Line-item audits live on the VanLoadingLine morph. Match surviving
        // lines by auditable_id (an `updated` event snapshots only the changed
        // columns, not the unchanged van_loading_id) and deleted lines by the
        // JSON van_loading_id the created/deleted snapshots carry.
        $lineIds = $vl->lines()->pluck('id');

        $lineEvents = AuditTrail::query()
            ->with('user:id,name')
            ->where('auditable_type', (new VanLoadingLine)->getMorphClass())
            ->where(function ($q) use ($id, $lineIds) {
                $q->whereIn('auditable_id', $lineIds)
                    ->orWhereRaw("(new_values->>'van_loading_id')::int = ?", [$id])
                    ->orWhereRaw("(old_values->>'van_loading_id')::int = ?", [$id]);
            })
            ->get($columns);

        $events = $parentEvents->concat($lineEvents)
            ->sortByDesc(fn ($e) => [$e->created_at->getTimestamp(), $e->id])
            ->values();

        return response()->json([
            'creator' => $vl->creator,
            'created_at' => $vl->created_at,
            'updated_at' => $vl->updated_at,
            'events' => $events,
        ]);
    }

    /**
     * Relations returned by detail-shaped responses (show/store/update/post/…).
     * Loads the full line + return collections (small per document) plus the
     * item tier-config columns the client needs for UOM options.
     */
    private static function detailRelations(): array
    {
        return [
            'salesman:id,name,code',
            'lines',
            // supplier rides along for the scan page's per-supplier grouping.
            'lines.item:id,code,description,short_description,supplier_id,'
                .'piece_barcode,case_barcode,case_conversion,whole_barcode,whole_conversion',
            'lines.item.supplier:id,code,name',
            'returns',
        ];
    }

    /**
     * Build a persisted line row from request input. When `item_id` is present
     * the description is resolved from the item master (authoritative); free-text
     * lines (no item_id) keep the supplied description. `van_invoice_price/cost`
     * are derived qty × unit — mirrors the legacy van-booking math.
     */
    private function lineAttributes(array $in, int $index, string $headerLocation): array
    {
        $qty = (float) ($in['qty'] ?? 0);
        $conversion = (float) ($in['conversion'] ?? 1);
        $vanUnitPrice = (float) ($in['van_unit_price'] ?? 0);
        $vanUnitCost = (float) ($in['van_unit_cost'] ?? 0);

        $description = $in['item_description'] ?? null;
        if (! empty($in['item_id'])) {
            $item = Item::find($in['item_id']);
            if ($item) {
                $description = $item->short_description ?? $item->description ?? $description;
            }
        }

        return [
            'line_number' => $index + 1,
            'item_id' => $in['item_id'] ?? null,
            'item_description' => $description,
            'qty' => $qty,
            'uom' => $in['uom'] ?? null,
            'conversion' => $conversion,
            'van_unit_price' => $vanUnitPrice,
            'van_invoice_price' => round($qty * $vanUnitPrice, 2),
            'van_unit_cost' => $vanUnitCost,
            'van_invoice_cost' => round($qty * $vanUnitCost, 2),
            'price' => 0,
            'amount' => 0,
            'scanned_qty' => 0,
            'location' => $headerLocation,
        ];
    }

    private function recomputeLoadedTotals(VanLoading $vl): void
    {
        $lines = $vl->lines()->get();

        $vl->update([
            'loaded_qty' => round((float) $lines->sum('qty'), 2),
            'loaded_value' => round((float) $lines->sum('van_invoice_price'), 2),
            'loaded_cost' => round((float) $lines->sum('van_invoice_cost'), 2),
        ]);
    }

    private function lineRules(): array
    {
        return [
            'items' => ['required', 'array', 'min:1'],
            'items.*.id' => ['nullable', 'integer'],
            'items.*.item_id' => ['nullable', 'integer', 'exists:items,id'],
            'items.*.item_description' => ['nullable', 'string', 'max:35'],
            'items.*.qty' => ['required', 'numeric', 'gt:0'],
            'items.*.uom' => ['nullable', 'string', 'max:6'],
            'items.*.conversion' => ['nullable', 'numeric', 'min:1'],
            'items.*.van_unit_price' => ['required', 'numeric', 'min:0'],
            'items.*.van_unit_cost' => ['nullable', 'numeric', 'min:0'],
        ];
    }

    private function headerRules(bool $isUpdate = false): array
    {
        return [
            'salesman_id' => [$isUpdate ? 'sometimes' : 'required', 'integer', 'exists:salesmen,id'],
            'delivery_date' => [$isUpdate ? 'sometimes' : 'required', 'date'],
            'location' => ['nullable', 'in:STOCKROOM,SELLING AREA'],
            'vehicle' => ['nullable', 'string', 'max:15'],
            'vehicle_desc' => ['nullable', 'string', 'max:30'],
            'area' => ['nullable', 'string', 'max:30'],
            'route' => ['nullable', 'integer'],
            'remarks' => ['nullable', 'string', 'max:100'],
        ];
    }
}
