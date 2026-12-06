<?php

namespace App\Http\Controllers;

use App\Events\EntityChanged;
use App\Http\Controllers\Concerns\DiffsLineItems;
use App\Http\Controllers\Concerns\ResolvesConcurrentUpdate;
use App\Models\AuditTrail;
use App\Models\DocStatus;
use App\Models\LocationTransfer;
use App\Models\LocationTransferItem;
use App\Services\LocationTransferPdfService;
use App\Services\LocationTransferPostService;
use App\Services\LocationTransferUnpostService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\DB;

class LocationTransferController extends Controller
{
    use DiffsLineItems;
    use ResolvesConcurrentUpdate;

    private const ENDPOINT = 'location-transfers';

    /** Single source of truth for detail-payload eager loads. */
    public static function detailRelations(): array
    {
        return ['items', 'creator:id,name'];
    }

    private static function pdfResponse(string $content, int|string $id): Response
    {
        return response($content, 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => "inline; filename=\"LT-{$id}.pdf\"",
        ]);
    }

    /**
     * Build location-transfer line attributes from a payload. A location
     * transfer is a location-only move, so lines carry no pricing/discounts —
     * the only running totals are quantity (and an informational amount).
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
                'item_price' => $price,
            ];

            $totalAmount += $amount;
            $totalQty += $qty;
        }

        return [$lineData, round($totalAmount, 2), $totalQty];
    }

    public function index(Request $request): JsonResponse
    {
        $query = LocationTransfer::query();

        if ($search = $request->input('search')) {
            $query->where(function ($q) use ($search) {
                $q->where('location_transfers.id', 'like', "%{$search}%")
                    ->orWhere('location_transfers.id', 'like', "%{$search}%");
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
        $sortableColumns = ['id', 'doc_date', 'from_location', 'to_location'];

        if (in_array($sortBy, $sortableColumns)) {
            $query->orderByNullsLast($sortBy, $sortDirection);
        } else {
            $query->orderByNullsLast('id', $sortDirection);
        }

        return response()->json($query->paginate($perPage));
    }

    public function show(int $id): JsonResponse
    {
        $lt = LocationTransfer::with(['items'])->findOrFail($id);

        return response()->json($lt);
    }

    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate($this->headerRules());
        if ($same = $this->sameLocationError($validated['from_location'] ?? null, $validated['to_location'] ?? null)) {
            return $same;
        }
        $request->validate([
            'items' => ['required', 'array', 'min:1'],
            'items.*.item_id' => ['nullable', 'integer'],
            'items.*.item_description' => ['nullable', 'string', 'max:35'],
            'items.*.qty' => ['required', 'numeric', 'gt:0'],
            'items.*.uom' => ['nullable', 'string', 'max:6'],
            'items.*.conversion' => ['nullable', 'numeric', 'min:1'],
            'items.*.item_price' => ['nullable', 'numeric', 'min:0'],
        ]);

        $validated['doc_status_id'] = DocStatus::idFor('OPEN');
        $validated['created_by'] = $request->user()?->id;

        [$lineData, $totalAmount, $totalQty] = $this->buildLines($request->input('items'));

        $lt = DB::transaction(function () use ($validated, $lineData, $totalAmount, $totalQty) {
            $lt = LocationTransfer::create($validated);

            foreach ($lineData as $line) {
                $lt->items()->create($line);
            }

            $lt->update([
                'doc_amount' => $totalAmount,
                'doc_vat' => round($totalAmount - ($totalAmount / 1.12), 2),
                'doc_qty' => $totalQty,
            ]);

            return $lt;
        });

        return response()->json($lt->load('items'), 201);
    }

    public function update(Request $request, int $id): JsonResponse
    {
        $lt = LocationTransfer::findOrFail($id);
        if ($lt->doc_status_name !== 'OPEN') {
            return response()->json(['message' => 'Only OPEN location transfers can be edited.'], 422);
        }

        if ($conflict = $this->detectUpdateConflicts($request, $lt, array_keys($this->headerRules(true)))) {
            return $conflict;
        }

        $validated = $request->validate($this->headerRules(true));
        // A partial update may send only one side; compare against what stands.
        if ($same = $this->sameLocationError(
            array_key_exists('from_location', $validated) ? $validated['from_location'] : $lt->from_location,
            array_key_exists('to_location', $validated) ? $validated['to_location'] : $lt->to_location,
        )) {
            return $same;
        }
        $validated['updated_by'] = $request->user()?->id;

        DB::transaction(function () use ($lt, $validated, $request) {
            if ($request->has('items')) {
                $request->validate([
                    'items' => ['array', 'min:1'],
                    'items.*.qty' => ['required', 'numeric', 'gt:0'],
                ]);

                [$lineData, $totalAmount, $totalQty] = $this->buildLines($request->input('items'));

                // Diff/upsert by item+uom so per-line edits are audited and ids
                // stay stable (see DiffsLineItems).
                $clientIds = array_map(fn ($l) => $l['id'] ?? null, $request->input('items'));
                $this->upsertLines(
                    $lt->items(),
                    $lineData,
                    $clientIds,
                    fn ($a) => ($a['item_id'] ?? '').'|'.($a['uom'] ?? ''),
                );

                $validated['doc_amount'] = $totalAmount;
                $validated['doc_vat'] = round($totalAmount - ($totalAmount / 1.12), 2);
                $validated['doc_qty'] = $totalQty;
            }

            $lt->update($validated);
        });

        EntityChanged::dispatch(self::ENDPOINT, $lt->id, 'updated');

        return response()->json($lt->fresh()->load(self::detailRelations()));
    }

    public function post(int $id, Request $request): JsonResponse
    {
        $lt = LocationTransfer::findOrFail($id);

        try {
            $lt = LocationTransferPostService::post($lt, $request->user()?->id);
        } catch (\RuntimeException $e) {
            return response()->json(['message' => $e->getMessage()], 422);
        }

        $lt->logAuditAction('posted', ['doc_status' => 'OPEN'], ['doc_status' => 'POSTED']);

        EntityChanged::dispatch(self::ENDPOINT, $lt->id, 'posted');

        return response()->json($lt->load('items'));
    }

    public function unpost(int $id, Request $request): JsonResponse
    {
        $request->validate(['unposted_reason' => ['required', 'string', 'max:30']]);

        $lt = LocationTransfer::findOrFail($id);

        try {
            $lt = LocationTransferUnpostService::unpost($lt, $request->input('unposted_reason'), $request->user()?->id);
        } catch (\RuntimeException $e) {
            return response()->json(['message' => $e->getMessage()], 422);
        }

        EntityChanged::dispatch(self::ENDPOINT, $lt->id, 'unposted');

        return response()->json($lt->fresh()->load(self::detailRelations()));
    }

    public function print(int $id, Request $request): Response|JsonResponse
    {
        $lt = LocationTransfer::findOrFail($id);
        $status = $lt->doc_status_name;

        if (! in_array($status, ['POSTED', 'PRINTED'], true)) {
            return response()->json(['message' => 'Only POSTED location transfers can be printed.'], 422);
        }

        $action = $lt->lastAuditedAt('printed') ? 'reprinted' : 'printed';

        if ($status !== 'PRINTED') {
            $lt->update([
                'doc_status_id' => DocStatus::idFor('PRINTED'),
                'updated_by' => $request->user()?->id,
            ]);
            $lt->logAuditAction($action, ['doc_status' => $status], ['doc_status' => 'PRINTED']);
        } else {
            $lt->logAuditAction($action);
        }

        EntityChanged::dispatch(self::ENDPOINT, $lt->id, 'updated');

        return self::pdfResponse(LocationTransferPdfService::generate($lt->fresh()), $lt->id);
    }

    public function cancel(int $id, Request $request): JsonResponse
    {
        $request->validate(['cancelled_reason' => ['required', 'string', 'max:30']]);
        $lt = LocationTransfer::findOrFail($id);
        if ($lt->doc_status_name !== 'OPEN') {
            return response()->json(['message' => 'Only OPEN location transfers can be cancelled.'], 422);
        }
        $lt->update([
            'doc_status_id' => DocStatus::idFor('CANCELLED'),
            'cancelled_reason' => $request->input('cancelled_reason'),
            'updated_by' => $request->user()?->id,
        ]);

        $lt->logAuditAction(
            'cancelled',
            ['doc_status' => 'OPEN'],
            ['doc_status' => 'CANCELLED'],
            ['reason' => $request->input('cancelled_reason')],
        );

        EntityChanged::dispatch(self::ENDPOINT, $lt->id, 'cancelled');

        return response()->json($lt->fresh()->load('items'));
    }

    public function destroy(int $id): JsonResponse
    {
        $lt = LocationTransfer::findOrFail($id);
        if ($lt->doc_status_name !== 'OPEN') {
            return response()->json(['message' => 'Only OPEN location transfers can be deleted.'], 422);
        }
        $lt->delete();

        EntityChanged::dispatch(self::ENDPOINT, $lt->id, 'deleted');

        return response()->json(null, 204);
    }

    public function auditTrails(int $id): JsonResponse
    {
        $locationTransfer = LocationTransfer::findOrFail($id);
        $locationTransfer->load('creator:id,name,code');

        $columns = ['id', 'user_id', 'action', 'old_values', 'new_values', 'metadata', 'created_at', 'auditable_type', 'auditable_id'];

        $parentEvents = $locationTransfer->auditTrails()->with('user:id,name')->get($columns);

        // Line-item audits live on the LocationTransferItem morph. Match surviving
        // lines by auditable_id (an `updated` event only snapshots the changed
        // columns — not the unchanged location_transfer_id — so a JSON lookup
        // alone misses edits), and deleted lines (whose id is gone) by the JSON
        // location_transfer_id that created/deleted snapshots carry.
        $itemIds = $locationTransfer->items()->pluck('id');

        $itemEvents = AuditTrail::query()
            ->with('user:id,name')
            ->where('auditable_type', (new LocationTransferItem)->getMorphClass())
            ->where(function ($q) use ($id, $itemIds) {
                $q->whereIn('auditable_id', $itemIds)
                    ->orWhereRaw("(new_values->>'location_transfer_id')::int = ?", [$id])
                    ->orWhereRaw("(old_values->>'location_transfer_id')::int = ?", [$id]);
            })
            ->get($columns);

        $events = $parentEvents->concat($itemEvents)
            ->sortByDesc(fn ($e) => [$e->created_at->getTimestamp(), $e->id])
            ->values();

        return response()->json([
            'creator' => $locationTransfer->creator,
            'created_at' => $locationTransfer->created_at,
            'updated_at' => $locationTransfer->updated_at,
            'events' => $events,
        ]);
    }

    /**
     * A transfer moves stock between two different locations — legacy refused
     * the same one on both sides ("Unable to accept same location!").
     */
    private function sameLocationError(?string $from, ?string $to): ?JsonResponse
    {
        if ($from !== null && $to !== null && $from === $to) {
            return response()->json(['message' => 'From and To location must be different.'], 422);
        }

        return null;
    }

    private function headerRules(bool $isUpdate = false): array
    {
        return [
            'doc_date' => [$isUpdate ? 'sometimes' : 'required', 'date'],
            'from_location' => ['nullable', 'in:STOCKROOM,SELLING AREA,BAD ORDER'],
            'to_location' => ['nullable', 'in:STOCKROOM,SELLING AREA,BAD ORDER'],
            'ref_no' => ['nullable', 'string', 'max:15'],
            'ref_date' => ['nullable', 'date'],
            'remarks' => ['nullable', 'string', 'max:100'],
        ];
    }
}
