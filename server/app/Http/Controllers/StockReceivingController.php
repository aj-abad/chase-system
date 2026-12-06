<?php

namespace App\Http\Controllers;

use App\Events\EntityChanged;
use App\Http\Controllers\Concerns\DiffsLineItems;
use App\Http\Controllers\Concerns\ResolvesConcurrentUpdate;
use App\Http\Controllers\Concerns\ScansReturnLines;
use App\Models\AuditTrail;
use App\Models\DocStatus;
use App\Models\Item;
use App\Models\PurchaseOrder;
use App\Models\StockReceiving;
use App\Models\StockReceivingItem;
use App\Services\PoReceivingGuard;
use App\Services\StockReceivingPdfService;
use App\Services\StockReceivingPostService;
use App\Services\StockReceivingUnpostService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class StockReceivingController extends Controller
{
    use DiffsLineItems;
    use ResolvesConcurrentUpdate;
    use ScansReturnLines;

    private const ENDPOINT = 'stock-receivings';

    /** Single source of truth for detail-payload eager loads. */
    public static function detailRelations(): array
    {
        return ['supplier', 'items.item', 'batches', 'creator:id,name'];
    }

    private static function pdfResponse(string $content, int|string $id): Response
    {
        return response($content, 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => "inline; filename=\"RR-{$id}.pdf\"",
        ]);
    }

    /**
     * Resolve a line's conversion authoritatively from the item master. PC is
     * always 1; CS/WH use the item's case/whole conversion. Receiving in a unit
     * the item has no conversion configured for is rejected (legacy "Unit has no
     * Conversion!") instead of silently costing a case as a single piece.
     */
    private static function resolveConversion(mixed $itemId, string $uom, int $index): float
    {
        if ($uom === 'PC' || ! $itemId) {
            return 1.0;
        }

        $field = ['CS' => 'case_conversion', 'WH' => 'whole_conversion'][$uom] ?? null;
        if (! $field) {
            return 1.0;
        }

        $item = Item::find($itemId);
        $conversion = (float) ($item?->{$field} ?? 0);

        if ($conversion <= 0) {
            throw ValidationException::withMessages([
                "items.{$index}.uom" => 'Unit has no Conversion! Item '.($item->code ?? $itemId)." has no {$uom} conversion configured.",
            ]);
        }

        return $conversion;
    }

    /**
     * Build receiving line attributes from a manual-entry payload (cascading
     * 5-tier discounts → rr_item_cost). Shared by store() and update().
     *
     * @param  array<int, array<string, mixed>>  $items
     * @return array{0: array<int, array<string, mixed>>, 1: float, 2: float} [$lineData, $totalAmount, $totalQty]
     */
    private function buildLines(array $items, ?string $headerLocation): array
    {
        $lineData = [];
        $totalAmount = 0;
        $totalQty = 0;

        foreach ($items as $index => $lineInput) {
            $qty = (float) ($lineInput['qty'] ?? 0);
            $uom = $lineInput['uom'] ?? 'PC';
            $conversion = self::resolveConversion($lineInput['item_id'] ?? null, $uom, $index);
            $unitCost = (float) ($lineInput['rr_unit_cost'] ?? 0);
            // The unit cost is per ENTERED unit (a case's cost on a CS line, as
            // the PO it was copied from), so gross is qty × cost; the
            // authoritative conversion is still resolved here for the piece
            // count and the per-piece unit_net_cost below.
            $grossCost = $qty * $unitCost;

            $net = $grossCost;
            foreach (['discount_1', 'discount_2', 'discount_3', 'discount_4', 'discount_5'] as $disc) {
                $pct = (float) ($lineInput[$disc] ?? 0);
                if ($pct > 0) {
                    $net *= (1 - $pct / 100);
                }
            }
            $net -= (float) ($lineInput['discount_additional'] ?? 0);
            $itemCost = round(max(0, $net), 2);

            $lineData[] = [
                'line_number' => $index + 1,
                'item_id' => $lineInput['item_id'] ?? null,
                'item_description' => $lineInput['item_description'] ?? null,
                'qty' => $qty,
                'uom' => $lineInput['uom'] ?? null,
                'conversion' => $conversion,
                'rr_unit_cost' => $unitCost,
                'rr_gross_cost' => round($grossCost, 2),
                'discount_1' => $lineInput['discount_1'] ?? 0,
                'discount_2' => $lineInput['discount_2'] ?? 0,
                'discount_3' => $lineInput['discount_3'] ?? 0,
                'discount_4' => $lineInput['discount_4'] ?? 0,
                'discount_5' => $lineInput['discount_5'] ?? 0,
                'discount_additional' => $lineInput['discount_additional'] ?? 0,
                'rr_item_cost' => $itemCost,
                'net_cost' => $itemCost,
                'unit_net_cost' => $qty > 0 ? round($itemCost / ($qty * $conversion), 4) : 0,
                'supplier_id' => $lineInput['supplier_id'] ?? null,
                'location' => $lineInput['location'] ?? $headerLocation ?? null,
            ];

            $totalAmount += $itemCost;
            $totalQty += $qty;
        }

        return [$lineData, round($totalAmount, 2), $totalQty];
    }

    public function index(Request $request): JsonResponse
    {
        $query = StockReceiving::with(['supplier:id,name,code']);

        if ($search = $request->input('search')) {
            $query->where(function ($q) use ($search) {
                $q->where('stock_receivings.id', 'like', "%{$search}%")
                    ->orWhereHas('supplier', fn ($sq) => $sq->where('name', 'like', "%{$search}%"))
                    ->orWhere('po_number', 'like', "%{$search}%");
            });
        }

        if ($request->filled('doc_status_id')) {
            $query->whereIn('doc_status_id', explode(',', $request->input('doc_status_id')));
        }
        // Receiving counts goods before posting; completed scans return to the office.
        if ($request->boolean('scannable')) {
            $query->withStatus('OPEN')->whereNull('scan_completed_at')->whereHas('items');
        }
        if ($request->filled('supplier_id')) {
            $query->whereIn('supplier_id', explode(',', $request->input('supplier_id')));
        }
        if ($request->filled('po_number')) {
            $query->where('po_number', $request->input('po_number'));
        }
        if ($request->filled('date_from')) {
            $query->where('rr_date', '>=', $request->input('date_from'));
        }
        if ($request->filled('date_to')) {
            $query->where('rr_date', '<=', $request->input('date_to'));
        }

        $perPage = $request->input('per_page', 100);

        $sortBy = $request->input('sort_by', 'id');
        $sortDirection = $request->input('sort_direction', 'desc');
        $sortDirection = in_array($sortDirection, ['asc', 'desc']) ? $sortDirection : 'desc';

        $sortableColumns = [
            'id', 'rr_date', 'rr_amount', 'po_number',
        ];

        if (in_array($sortBy, $sortableColumns)) {
            $query->orderByNullsLast($sortBy, $sortDirection);
        } else {
            $query->orderByNullsLast('id', $sortDirection);
        }

        return response()->json($query->paginate($perPage));
    }

    public function show(int $id): JsonResponse
    {
        $rr = StockReceiving::with(self::detailRelations())->findOrFail($id);

        return response()->json($rr);
    }

    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate($this->headerRules());
        $request->validate([
            'items' => ['required', 'array', 'min:1'],
            'items.*.item_id' => ['nullable', 'integer'],
            'items.*.item_description' => ['nullable', 'string', 'max:100'],
            'items.*.qty' => ['required', 'numeric', 'gt:0'],
            'items.*.uom' => ['nullable', 'string', 'max:10'],
            'items.*.conversion' => ['nullable', 'numeric', 'min:1'],
            'items.*.rr_unit_cost' => ['nullable', 'numeric', 'min:0'],
            'items.*.rr_gross_cost' => ['nullable', 'numeric', 'min:0'],
            'items.*.discount_1' => ['nullable', 'numeric'],
            'items.*.discount_2' => ['nullable', 'numeric'],
            'items.*.discount_3' => ['nullable', 'numeric'],
            'items.*.discount_4' => ['nullable', 'numeric'],
            'items.*.discount_5' => ['nullable', 'numeric'],
            'items.*.discount_additional' => ['nullable', 'numeric'],
            'items.*.supplier_id' => ['nullable', 'integer', 'exists:suppliers,id'],
            'items.*.location' => ['nullable', 'in:STOCKROOM,SELLING AREA'],
        ]);

        $validated['doc_status_id'] = DocStatus::idFor('OPEN');
        $validated['created_by'] = $request->user()?->id;

        [$lineData, $totalAmount, $totalQty] = $this->buildLines($request->input('items'), $validated['location'] ?? null);

        $rr = DB::transaction(function () use ($validated, $lineData, $totalAmount, $totalQty) {
            $rr = StockReceiving::create($validated);

            foreach ($lineData as $line) {
                $rr->items()->create($line);
            }

            PoReceivingGuard::validate($rr->load('items'));

            $rr->update([
                'rr_amount' => $totalAmount,
                'rr_vat' => round($totalAmount - ($totalAmount / 1.12), 2),
                'rr_qty' => $totalQty,
            ]);

            return $rr;
        });

        return response()->json($rr->load(['supplier', 'items']), 201);
    }

    /**
     * Create a stock receiving pre-populated from a posted Purchase Order.
     */
    public function createFromPo(int $poId, Request $request): JsonResponse
    {
        $input = $request->validate([
            'ref_no' => ['nullable', 'string', 'max:20'],
            'for_scanning' => ['nullable', 'boolean'],
        ]);
        if (! empty($input['for_scanning']) && trim($input['ref_no'] ?? '') === '') {
            throw ValidationException::withMessages(['ref_no' => 'Enter the supplier invoice number.']);
        }
        $po = PurchaseOrder::with('items')->findOrFail($poId);

        if (! in_array($po->doc_status_name, ['POSTED', 'PRINTED'], true)) {
            return response()->json(['message' => 'Purchase order must be POSTED.'], 422);
        }

        $userId = $request->user()?->id;

        $rr = DB::transaction(function () use ($po, $userId, $input) {
            PurchaseOrder::whereKey($po->id)->lockForUpdate()->first();
            $remaining = PoReceivingGuard::remaining($po);
            $rr = StockReceiving::create([
                'rr_date' => now()->toDateString(),
                'po_number' => $po->id,
                'po_date' => $po->doc_date,
                'location' => $po->location,
                'supplier_id' => $po->supplier_id,
                'terms' => $po->terms,
                'ref_no' => $input['ref_no'] ?? null,
                'scan_started_at' => ! empty($input['for_scanning']) ? now() : null,
                'doc_status_id' => DocStatus::idFor('OPEN'),
                'created_by' => $userId,
            ]);

            $totalAmount = 0;
            $totalQty = 0;

            foreach ($po->items as $index => $poLine) {
                $conversion = max(1, (float) $poLine->conversion);
                $pieces = min((float) $poLine->qty * $conversion, max(0, $remaining[$poLine->item_id] ?? 0));
                $remaining[$poLine->item_id] -= $pieces;
                if ($pieces <= 0) {
                    continue;
                }
                $qty = round($pieces / $conversion, 2);
                $itemCost = round($qty * (float) $poLine->po_unit_cost, 2);

                $rr->items()->create([
                    'line_number' => $index + 1,
                    'item_id' => $poLine->item_id,
                    'item_description' => $poLine->item_description ?? null,
                    'qty' => $qty,
                    'uom' => $poLine->uom,
                    'conversion' => $poLine->conversion ?? 1,
                    'rr_unit_cost' => $poLine->po_unit_cost ?? 0,
                    'rr_gross_cost' => $itemCost,
                    'rr_item_cost' => $itemCost,
                    'net_cost' => $itemCost,
                    'unit_net_cost' => (float) $poLine->po_unit_cost / $conversion,
                    'po_cost' => $poLine->po_unit_cost ?? 0,
                    'po_qty' => $poLine->qty,
                    'po_uom' => $poLine->uom,
                    'po_conversion' => $poLine->conversion ?? 1,
                    'po_amount' => $itemCost,
                    'supplier_id' => $poLine->supplier_id ?? null,
                    'location' => $rr->location,
                ]);

                $totalAmount += $itemCost;
                $totalQty += $qty;
            }

            if ($rr->items()->doesntExist()) {
                throw ValidationException::withMessages(['po_number' => 'This purchase order has no outstanding items.']);
            }

            $rr->update([
                'rr_amount' => round($totalAmount, 2),
                'rr_vat' => round($totalAmount - ($totalAmount / 1.12), 2),
                'rr_qty' => $totalQty,
                'po_amount' => $po->po_amount,
                'po_qty' => $po->po_qty,
            ]);

            return $rr;
        });

        return response()->json($rr->load(['supplier', 'items']), 201);
    }

    public function update(Request $request, int $id): JsonResponse
    {
        $rr = StockReceiving::findOrFail($id);

        if ($rr->doc_status_name !== 'OPEN') {
            return response()->json(['message' => 'Only OPEN stock receivings can be edited.'], 422);
        }

        if ($conflict = $this->detectUpdateConflicts($request, $rr, array_keys($this->headerRules(true)))) {
            return $conflict;
        }

        $validated = $request->validate($this->headerRules(true));
        $validated['updated_by'] = $request->user()?->id;

        DB::transaction(function () use ($rr, $validated, $request) {
            if ($request->has('items')) {
                $request->validate([
                    'items' => ['array', 'min:1'],
                    'items.*.qty' => ['required', 'numeric', 'gt:0'],
                ]);

                [$lineData, $totalAmount, $totalQty] = $this->buildLines(
                    $request->input('items'),
                    $validated['location'] ?? $rr->location,
                );

                // Diff/upsert by item+uom so per-line edits are audited and ids
                // stay stable (see DiffsLineItems) instead of wipe-and-reinsert.
                $clientIds = array_map(fn ($l) => $l['id'] ?? null, $request->input('items'));
                $this->upsertLines(
                    $rr->items(),
                    $lineData,
                    $clientIds,
                    fn ($a) => ($a['item_id'] ?? '').'|'.($a['uom'] ?? ''),
                );

                $validated['rr_amount'] = $totalAmount;
                $validated['rr_vat'] = round($totalAmount - ($totalAmount / 1.12), 2);
                $validated['rr_qty'] = $totalQty;
            }

            $rr->update($validated);
            PoReceivingGuard::validate($rr->fresh()->load('items'));
        });

        EntityChanged::dispatch(self::ENDPOINT, $rr->id, 'updated');

        return response()->json($rr->fresh()->load(self::detailRelations()));
    }

    public function scan(int $id, Request $request): JsonResponse
    {
        return DB::transaction(function () use ($id, $request) {
            $rr = StockReceiving::lockForUpdate()->findOrFail($id);
            if ($rr->scan_completed_at) {
                return response()->json(['message' => 'Receiving scan is complete. Review the receipt before posting.'], 422);
            }
            $result = $this->scanReturnLine($rr, $request, self::ENDPOINT, 'stock receiving');
            if ($result->isSuccessful() && ! $rr->scan_started_at) {
                $rr->update(['scan_started_at' => now()]);
            }

            return $result;
        });
    }

    public function clearMisscans(int $id, Request $request): JsonResponse
    {
        return DB::transaction(fn () => $this->clearReturnMisscans(StockReceiving::lockForUpdate()->findOrFail($id), $request, self::ENDPOINT, 'stock receiving', self::detailRelations()));
    }

    /** Each supplier invoice becomes a separate receipt containing only counted goods. */
    public function finishScan(int $id, Request $request): JsonResponse
    {
        $rr = DB::transaction(function () use ($id, $request) {
            $rr = StockReceiving::lockForUpdate()->findOrFail($id);
            abort_unless($rr->doc_status_name === 'OPEN' && ! $rr->scan_completed_at, 422, 'Only an unfinished OPEN receiving can be completed.');
            $lines = $rr->items()->get();
            abort_if($lines->where('scan_qty', '>', 0)->isEmpty(), 422, 'Scan at least one item first.');
            foreach ($lines as $line) {
                abort_if((float) $line->scan_qty > (float) $line->qty, 422, 'Resolve over-scanned quantities before finishing.');
                if ((float) $line->scan_qty <= 0) {
                    $line->delete();

                    continue;
                }
                [$built] = $this->buildLines([array_merge($line->toArray(), ['qty' => $line->scan_qty])], $rr->location);
                $line->update($built[0]);
            }
            $rr->load('items');
            PoReceivingGuard::validate($rr);
            $amount = (float) $rr->items->sum('rr_item_cost');
            $rr->update(['rr_qty' => $rr->items->sum('qty'), 'rr_amount' => $amount, 'rr_vat' => round($amount - $amount / 1.12, 2), 'scan_completed_at' => now(), 'updated_by' => $request->user()?->id]);
            $rr->logAuditAction('scan_completed');

            return $rr;
        });
        EntityChanged::dispatch(self::ENDPOINT, $rr->id, 'updated');

        return response()->json($rr->fresh()->load(self::detailRelations()));
    }

    public function post(int $id, Request $request): JsonResponse
    {
        $rr = StockReceiving::findOrFail($id);

        try {
            $rr = StockReceivingPostService::post($rr, $request->user()?->id);
        } catch (\RuntimeException $e) {
            return response()->json(['message' => $e->getMessage()], 422);
        }

        $rr->logAuditAction('posted', ['doc_status' => 'OPEN'], ['doc_status' => 'POSTED']);

        EntityChanged::dispatch(self::ENDPOINT, $rr->id, 'posted');

        return response()->json($rr->load(['supplier', 'items']));
    }

    public function unpost(int $id, Request $request): JsonResponse
    {
        $request->validate(['unposted_reason' => ['required', 'string', 'max:30']]);

        $rr = StockReceiving::findOrFail($id);

        try {
            $rr = StockReceivingUnpostService::unpost($rr, $request->input('unposted_reason'), $request->user()?->id);
        } catch (\RuntimeException $e) {
            return response()->json(['message' => $e->getMessage()], 422);
        }

        EntityChanged::dispatch(self::ENDPOINT, $rr->id, 'unposted');

        return response()->json($rr->fresh()->load(self::detailRelations()));
    }

    public function print(int $id, Request $request): Response|JsonResponse
    {
        $rr = StockReceiving::findOrFail($id);
        $status = $rr->doc_status_name;

        if (! in_array($status, ['POSTED', 'PRINTED'], true)) {
            return response()->json(['message' => 'Only POSTED stock receivings can be printed.'], 422);
        }

        $action = $rr->lastAuditedAt('printed') ? 'reprinted' : 'printed';

        if ($status !== 'PRINTED') {
            $rr->update([
                'doc_status_id' => DocStatus::idFor('PRINTED'),
                'updated_by' => $request->user()?->id,
            ]);
            $rr->logAuditAction($action, ['doc_status' => $status], ['doc_status' => 'PRINTED']);
        } else {
            $rr->logAuditAction($action);
        }

        EntityChanged::dispatch(self::ENDPOINT, $rr->id, 'updated');

        // TRR014's detailed-cost variant: the costing copy opens the per-line
        // discount cascade. The plain slip is what the warehouse signs and
        // deliberately carries no supplier pricing.
        return self::pdfResponse(
            StockReceivingPdfService::generate($rr->fresh(), $request->boolean('detailed')),
            $rr->id,
        );
    }

    public function cancel(int $id, Request $request): JsonResponse
    {
        $request->validate([
            'cancelled_reason' => ['required', 'string', 'max:30'],
        ]);

        $rr = StockReceiving::findOrFail($id);

        if ($rr->doc_status_name !== 'OPEN') {
            return response()->json(['message' => 'Only OPEN stock receivings can be cancelled.'], 422);
        }

        $rr->update([
            'doc_status_id' => DocStatus::idFor('CANCELLED'),
            'cancelled_reason' => $request->input('cancelled_reason'),
            'updated_by' => $request->user()?->id,
        ]);

        $rr->logAuditAction(
            'cancelled',
            ['doc_status' => 'OPEN'],
            ['doc_status' => 'CANCELLED'],
            ['reason' => $request->input('cancelled_reason')],
        );

        EntityChanged::dispatch(self::ENDPOINT, $rr->id, 'cancelled');

        return response()->json($rr->fresh()->load(['supplier', 'items']));
    }

    public function auditTrails(int $id): JsonResponse
    {
        $stockReceiving = StockReceiving::findOrFail($id);
        $stockReceiving->load('creator:id,name,code');

        $columns = ['id', 'user_id', 'action', 'old_values', 'new_values', 'metadata', 'created_at', 'auditable_type', 'auditable_id'];

        $parentEvents = $stockReceiving->auditTrails()->with('user:id,name')->get($columns);

        // Line-item audits live on the StockReceivingItem morph. Match surviving lines
        // by auditable_id (an `updated` event only snapshots the changed columns —
        // not the unchanged stock_receiving_id — so a JSON lookup alone misses edits),
        // and deleted lines (whose id is gone) by the JSON stock_receiving_id that
        // created/deleted snapshots carry.
        $itemIds = $stockReceiving->items()->pluck('id');

        $itemEvents = AuditTrail::query()
            ->with('user:id,name')
            ->where('auditable_type', (new StockReceivingItem)->getMorphClass())
            ->where(function ($q) use ($id, $itemIds) {
                $q->whereIn('auditable_id', $itemIds)
                    ->orWhereRaw("(new_values->>'stock_receiving_id')::int = ?", [$id])
                    ->orWhereRaw("(old_values->>'stock_receiving_id')::int = ?", [$id]);
            })
            ->get($columns);

        $events = $parentEvents->concat($itemEvents)
            ->sortByDesc(fn ($e) => [$e->created_at->getTimestamp(), $e->id])
            ->values();

        return response()->json([
            'creator' => $stockReceiving->creator,
            'created_at' => $stockReceiving->created_at,
            'updated_at' => $stockReceiving->updated_at,
            'events' => $events,
        ]);
    }

    public function destroy(int $id): JsonResponse
    {
        $rr = StockReceiving::findOrFail($id);

        if ($rr->doc_status_name !== 'OPEN') {
            return response()->json(['message' => 'Only OPEN stock receivings can be deleted.'], 422);
        }

        $rr->delete();

        EntityChanged::dispatch(self::ENDPOINT, $rr->id, 'deleted');

        return response()->json(null, 204);
    }

    private function headerRules(bool $isUpdate = false): array
    {
        return [
            'rr_date' => [$isUpdate ? 'sometimes' : 'required', 'date'],
            'supplier_id' => [$isUpdate ? 'sometimes' : 'required', 'integer'],
            'location' => ['nullable', 'in:STOCKROOM,SELLING AREA'],
            'po_number' => ['nullable', 'integer'],
            'po_date' => ['nullable', 'date'],
            'ref_no' => ['nullable', 'string', 'max:20'],
            'ref_date' => ['nullable', 'date'],
            'ref_type' => ['nullable', 'string', 'max:10'],
            'terms' => ['nullable', 'numeric'],
            'doc_type' => ['nullable', 'string', 'max:10'],
            'vat_type' => ['nullable', 'string', 'max:10'],
            'remarks' => ['nullable', 'string', 'max:100'],
        ];
    }
}
