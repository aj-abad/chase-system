<?php

namespace App\Http\Controllers;

use App\Events\EntityChanged;
use App\Http\Controllers\Concerns\DiffsLineItems;
use App\Http\Controllers\Concerns\ResolvesConcurrentUpdate;
use App\Http\Controllers\Concerns\ScansReturnLines;
use App\Models\AuditTrail;
use App\Models\DamageMemo;
use App\Models\DamageMemoItem;
use App\Models\DocStatus;
use App\Models\PayStatus;
use App\Services\DamageMemoPdfService;
use App\Services\DamageMemoPostService;
use App\Services\DamageMemoUnpostService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\DB;

class DamageMemoController extends Controller
{
    use DiffsLineItems;
    use ResolvesConcurrentUpdate;
    use ScansReturnLines;

    private const ENDPOINT = 'damage-memos';

    /** Single source of truth for detail-payload eager loads. */
    public static function detailRelations(): array
    {
        return [
            'items', 'details', 'creator:id,name',
            'items.item:id,code,description,short_description,supplier_id,piece_barcode,case_barcode,whole_barcode',
            'items.item.supplier:id,code,name',
        ];
    }

    private static function pdfResponse(string $content, int|string $id): Response
    {
        return response($content, 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => "inline; filename=\"DM-{$id}.pdf\"",
        ]);
    }

    /**
     * Build damage-memo line attributes from a payload (cascading 5-tier
     * discounts → line amount). Shared by store() and update().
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
            $conversion = (float) ($lineInput['conversion'] ?? 1);
            $price = (float) ($lineInput['price'] ?? 0);
            // Price is per ENTERED unit — the net cost of a case on a CS line —
            // so gross is qty × price; conversion only feeds unit_net_cost.
            $grossAmount = $qty * $price;

            $net = $grossAmount;
            foreach (['discount_1', 'discount_2', 'discount_3', 'discount_4', 'discount_5'] as $disc) {
                $pct = (float) ($lineInput[$disc] ?? 0);
                if ($pct > 0) {
                    $net *= (1 - $pct / 100);
                }
            }
            $net -= (float) ($lineInput['discount_additional'] ?? 0);
            $lineAmount = round(max(0, $net), 2);

            $lineData[] = [
                'line_number' => $index + 1,
                'item_id' => $lineInput['item_id'] ?? null,
                'item_description' => $lineInput['item_description'] ?? null,
                'qty' => $qty,
                'uom' => $lineInput['uom'] ?? null,
                'conversion' => $conversion,
                'price' => $price,
                'amount' => $lineAmount,
                'gross' => round($grossAmount, 2),
                'return_type' => $lineInput['return_type'] ?? 'B.O.',
                'location' => $lineInput['location'] ?? $headerLocation ?? 'STOCKROOM',
                'discount_1' => $lineInput['discount_1'] ?? 0,
                'discount_2' => $lineInput['discount_2'] ?? 0,
                'discount_3' => $lineInput['discount_3'] ?? 0,
                'discount_4' => $lineInput['discount_4'] ?? 0,
                'discount_5' => $lineInput['discount_5'] ?? 0,
                'discount_additional' => $lineInput['discount_additional'] ?? 0,
                'discount_amount' => round($grossAmount - $lineAmount, 2),
                'net_cost' => $lineAmount,
                'unit_net_cost' => $qty > 0 ? round($lineAmount / ($qty * $conversion), 4) : 0,
            ];

            $totalAmount += $lineAmount;
            $totalQty += $qty;
        }

        return [$lineData, round($totalAmount, 2), $totalQty];
    }

    public function index(Request $request): JsonResponse
    {
        $query = DamageMemo::with(['supplier:id,name,code']);

        if ($search = $request->input('search')) {
            $query->where(function ($q) use ($search) {
                $q->where('damage_memos.id', 'like', "%{$search}%")
                    ->orWhereHas('supplier', fn ($sq) => $sq->where('name', 'like', "%{$search}%"));
            });
        }

        if ($request->filled('doc_status_id')) {
            $query->whereIn('doc_status_id', explode(',', $request->input('doc_status_id')));
        }
        // Scan-picker filter: the returns still being checked. The warehouse
        // counts the goods against the document before posting moves the
        // stock, so an OPEN return with lines is what the scan device lists
        // (see ScansReturnLines).
        if ($request->boolean('scannable')) {
            $query->withStatus('OPEN')->whereHas('items');
        }
        if ($request->filled('pay_status_id')) {
            $query->whereIn('pay_status_id', explode(',', $request->input('pay_status_id')));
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
        $sortableColumns = ['id', 'doc_date', 'dm_amount'];

        if (in_array($sortBy, $sortableColumns)) {
            $query->orderByNullsLast($sortBy, $sortDirection);
        } else {
            $query->orderByNullsLast('id', $sortDirection);
        }

        return response()->json($query->paginate($perPage));
    }

    public function show(int $id): JsonResponse
    {
        $dm = DamageMemo::with(['items', 'details'])->findOrFail($id);

        return response()->json($dm);
    }

    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate($this->headerRules());
        $request->validate([
            'items' => ['required', 'array', 'min:1'],
            'items.*.item_id' => ['nullable', 'integer'],
            'items.*.item_description' => ['nullable', 'string', 'max:35'],
            'items.*.qty' => ['required', 'numeric', 'gt:0'],
            'items.*.uom' => ['nullable', 'string', 'max:6'],
            'items.*.conversion' => ['nullable', 'numeric', 'min:1'],
            'items.*.price' => ['nullable', 'numeric', 'min:0'],
            'items.*.return_type' => ['required', 'string', 'in:GOOD,B.O.,LOOSE'],
            'items.*.location' => ['nullable', 'in:STOCKROOM,SELLING AREA,BAD ORDER'],
            'items.*.discount_1' => ['nullable', 'numeric'],
            'items.*.discount_2' => ['nullable', 'numeric'],
            'items.*.discount_3' => ['nullable', 'numeric'],
            'items.*.discount_4' => ['nullable', 'numeric'],
            'items.*.discount_5' => ['nullable', 'numeric'],
            'items.*.discount_additional' => ['nullable', 'numeric'],
        ]);

        $validated['doc_status_id'] = DocStatus::idFor('OPEN');
        $validated['pay_status_id'] = PayStatus::idFor('UNCLAIMED');
        $validated['created_by'] = $request->user()?->id;

        [$lineData, $totalAmount, $totalQty] = $this->buildLines($request->input('items'), $validated['location'] ?? null);

        $dm = DB::transaction(function () use ($validated, $lineData, $totalAmount, $totalQty) {
            $dm = DamageMemo::create($validated);

            foreach ($lineData as $line) {
                $dm->items()->create($line);
            }

            $dm->update([
                'dm_amount' => $totalAmount,
                'dm_vat' => round($totalAmount - ($totalAmount / 1.12), 2),
                'dm_qty' => $totalQty,
            ]);

            return $dm;
        });

        return response()->json($dm->load('items'), 201);
    }

    public function update(Request $request, int $id): JsonResponse
    {
        $dm = DamageMemo::findOrFail($id);
        if ($dm->doc_status_name !== 'OPEN') {
            return response()->json(['message' => 'Only OPEN damage memos can be edited.'], 422);
        }

        if ($conflict = $this->detectUpdateConflicts($request, $dm, array_keys($this->headerRules(true)))) {
            return $conflict;
        }

        $validated = $request->validate($this->headerRules(true));
        $validated['updated_by'] = $request->user()?->id;

        DB::transaction(function () use ($dm, $validated, $request) {
            if ($request->has('items')) {
                $request->validate([
                    'items' => ['array', 'min:1'],
                    'items.*.qty' => ['required', 'numeric', 'gt:0'],
                    'items.*.return_type' => ['required', 'string', 'in:GOOD,B.O.,LOOSE'],
                ]);

                [$lineData, $totalAmount, $totalQty] = $this->buildLines(
                    $request->input('items'),
                    $validated['location'] ?? $dm->location,
                );

                // Diff/upsert by item+uom+return-type so per-line edits are audited
                // and ids stay stable (see DiffsLineItems).
                $clientIds = array_map(fn ($l) => $l['id'] ?? null, $request->input('items'));
                $this->upsertLines(
                    $dm->items(),
                    $lineData,
                    $clientIds,
                    fn ($a) => ($a['item_id'] ?? '').'|'.($a['uom'] ?? '').'|'.($a['return_type'] ?? ''),
                );

                $validated['dm_amount'] = $totalAmount;
                $validated['dm_vat'] = round($totalAmount - ($totalAmount / 1.12), 2);
                $validated['dm_qty'] = $totalQty;
            }

            $dm->update($validated);
        });

        EntityChanged::dispatch(self::ENDPOINT, $dm->id, 'updated');

        return response()->json($dm->fresh()->load(self::detailRelations()));
    }

    /** The scan check on a return to supplier — see ScansReturnLines. */
    public function scan(int $id, Request $request): JsonResponse
    {
        return $this->scanReturnLine(DamageMemo::findOrFail($id), $request, 'damage-memos', 'damage memo');
    }

    public function clearMisscans(int $id, Request $request): JsonResponse
    {
        return $this->clearReturnMisscans(DamageMemo::findOrFail($id), $request, 'damage-memos', 'damage memo', self::detailRelations());
    }

    public function post(int $id, Request $request): JsonResponse
    {
        $dm = DamageMemo::findOrFail($id);
        try {
            $dm = DamageMemoPostService::post($dm, $request->user()?->id);
        } catch (\RuntimeException $e) {
            return response()->json(['message' => $e->getMessage()], 422);
        }

        $dm->logAuditAction('posted', ['doc_status' => 'OPEN'], ['doc_status' => 'POSTED']);

        EntityChanged::dispatch(self::ENDPOINT, $dm->id, 'posted');

        return response()->json($dm->load('items'));
    }

    public function unpost(int $id, Request $request): JsonResponse
    {
        $request->validate(['unposted_reason' => ['required', 'string', 'max:30']]);

        $dm = DamageMemo::findOrFail($id);

        try {
            $dm = DamageMemoUnpostService::unpost($dm, $request->input('unposted_reason'), $request->user()?->id);
        } catch (\RuntimeException $e) {
            return response()->json(['message' => $e->getMessage()], 422);
        }

        EntityChanged::dispatch(self::ENDPOINT, $dm->id, 'unposted');

        return response()->json($dm->fresh()->load(self::detailRelations()));
    }

    public function print(int $id, Request $request): Response|JsonResponse
    {
        $dm = DamageMemo::findOrFail($id);
        $status = $dm->doc_status_name;

        if (! in_array($status, ['POSTED', 'PRINTED'], true)) {
            return response()->json(['message' => 'Only POSTED damage memos can be printed.'], 422);
        }

        $action = $dm->lastAuditedAt('printed') ? 'reprinted' : 'printed';

        if ($status !== 'PRINTED') {
            $dm->update([
                'doc_status_id' => DocStatus::idFor('PRINTED'),
                'updated_by' => $request->user()?->id,
            ]);
            $dm->logAuditAction($action, ['doc_status' => $status], ['doc_status' => 'PRINTED']);
        } else {
            $dm->logAuditAction($action);
        }

        EntityChanged::dispatch(self::ENDPOINT, $dm->id, 'updated');

        return self::pdfResponse(DamageMemoPdfService::generate($dm->fresh()), $dm->id);
    }

    public function cancel(int $id, Request $request): JsonResponse
    {
        $request->validate(['cancelled_reason' => ['required', 'string', 'max:30']]);
        $dm = DamageMemo::findOrFail($id);
        if ($dm->doc_status_name !== 'OPEN') {
            return response()->json(['message' => 'Only OPEN damage memos can be cancelled.'], 422);
        }
        $dm->update([
            'doc_status_id' => DocStatus::idFor('CANCELLED'),
            'cancelled_reason' => $request->input('cancelled_reason'),
            'updated_by' => $request->user()?->id,
        ]);

        $dm->logAuditAction(
            'cancelled',
            ['doc_status' => 'OPEN'],
            ['doc_status' => 'CANCELLED'],
            ['reason' => $request->input('cancelled_reason')],
        );

        EntityChanged::dispatch(self::ENDPOINT, $dm->id, 'cancelled');

        return response()->json($dm->fresh()->load('items'));
    }

    public function destroy(int $id): JsonResponse
    {
        $dm = DamageMemo::findOrFail($id);
        if ($dm->doc_status_name !== 'OPEN') {
            return response()->json(['message' => 'Only OPEN damage memos can be deleted.'], 422);
        }
        $dm->delete();

        EntityChanged::dispatch(self::ENDPOINT, $dm->id, 'deleted');

        return response()->json(null, 204);
    }

    public function auditTrails(int $id): JsonResponse
    {
        $damageMemo = DamageMemo::findOrFail($id);
        $damageMemo->load('creator:id,name,code');

        $columns = ['id', 'user_id', 'action', 'old_values', 'new_values', 'metadata', 'created_at', 'auditable_type', 'auditable_id'];

        $parentEvents = $damageMemo->auditTrails()->with('user:id,name')->get($columns);

        // Line-item audits live on the DamageMemoItem morph. Match surviving lines
        // by auditable_id (an `updated` event only snapshots the changed columns —
        // not the unchanged damage_memo_id — so a JSON lookup alone misses edits),
        // and deleted lines (whose id is gone) by the JSON damage_memo_id that
        // created/deleted snapshots carry.
        $itemIds = $damageMemo->items()->pluck('id');

        $itemEvents = AuditTrail::query()
            ->with('user:id,name')
            ->where('auditable_type', (new DamageMemoItem)->getMorphClass())
            ->where(function ($q) use ($id, $itemIds) {
                $q->whereIn('auditable_id', $itemIds)
                    ->orWhereRaw("(new_values->>'damage_memo_id')::int = ?", [$id])
                    ->orWhereRaw("(old_values->>'damage_memo_id')::int = ?", [$id]);
            })
            ->get($columns);

        $events = $parentEvents->concat($itemEvents)
            ->sortByDesc(fn ($e) => [$e->created_at->getTimestamp(), $e->id])
            ->values();

        return response()->json([
            'creator' => $damageMemo->creator,
            'created_at' => $damageMemo->created_at,
            'updated_at' => $damageMemo->updated_at,
            'events' => $events,
        ]);
    }

    private function headerRules(bool $isUpdate = false): array
    {
        return [
            'doc_date' => [$isUpdate ? 'sometimes' : 'required', 'date'],
            'supplier_id' => [$isUpdate ? 'sometimes' : 'required', 'integer'],
            'location' => ['nullable', 'in:STOCKROOM,SELLING AREA,BAD ORDER'],
            'rr_no' => ['nullable', 'integer'],
            'rr_date' => ['nullable', 'date'],
            'ref_no' => ['nullable', 'string', 'max:15'],
            'ref_date' => ['nullable', 'date'],
            'remarks' => ['nullable', 'string', 'max:100'],
            'doc_type' => ['nullable', 'string', 'max:20'],
        ];
    }
}
