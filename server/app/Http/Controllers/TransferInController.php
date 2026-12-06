<?php

namespace App\Http\Controllers;

use App\Events\EntityChanged;
use App\Http\Controllers\Concerns\DiffsLineItems;
use App\Http\Controllers\Concerns\ResolvesConcurrentUpdate;
use App\Models\AuditTrail;
use App\Models\DocStatus;
use App\Models\TransferIn;
use App\Models\TransferInItem;
use App\Models\TransferOut;
use App\Services\TransferInPdfService;
use App\Services\TransferInPostService;
use App\Services\TransferInUnpostService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\DB;

class TransferInController extends Controller
{
    use DiffsLineItems;
    use ResolvesConcurrentUpdate;

    private const ENDPOINT = 'transfer-ins';

    /** Single source of truth for detail-payload eager loads. */
    public static function detailRelations(): array
    {
        return ['items', 'creator:id,name', 'supplier:id,code,name', 'branch:id,code,name'];
    }

    private static function pdfResponse(string $content, int|string $id): Response
    {
        return response($content, 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => "inline; filename=\"TI-{$id}.pdf\"",
        ]);
    }

    /**
     * Build transfer-in line attributes from a payload. A transfer in is a
     * stock-IN move, so lines carry no pricing/discounts — the only running
     * total is quantity.
     *
     * @param  array<int, array<string, mixed>>  $items
     * @return array{0: array<int, array<string, mixed>>, 1: float} [$lineData, $totalQty]
     */
    private function buildLines(array $items): array
    {
        $lineData = [];
        $totalQty = 0;

        foreach ($items as $index => $lineInput) {
            $qty = (float) ($lineInput['qty'] ?? 0);
            $conversion = (float) ($lineInput['conversion'] ?? 1);

            $lineData[] = [
                'line_number' => $index + 1,
                'item_id' => $lineInput['item_id'] ?? null,
                'item_description' => $lineInput['item_description'] ?? null,
                'qty' => $qty,
                'uom' => $lineInput['uom'] ?? null,
                'conversion' => $conversion,
            ];

            $totalQty += $qty;
        }

        return [$lineData, $totalQty];
    }

    public function index(Request $request): JsonResponse
    {
        $query = TransferIn::with(['supplier:id,code,name', 'branch:id,code,name']);

        if ($search = $request->input('search')) {
            $query->where(function ($q) use ($search) {
                $q->where('transfer_ins.id', 'like', "%{$search}%")
                    ->orWhereHas('supplier', fn ($sq) => $sq->where('name', 'ilike', "%{$search}%")->orWhere('code', 'ilike', "%{$search}%"))
                    ->orWhereHas('branch', fn ($bq) => $bq->where('name', 'ilike', "%{$search}%"));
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
        $ti = TransferIn::with(self::detailRelations())->findOrFail($id);

        return response()->json($ti);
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
        ]);

        $validated['doc_status_id'] = DocStatus::idFor('OPEN');
        $validated['created_by'] = $request->user()?->id;

        [$lineData, $totalQty] = $this->buildLines($request->input('items'));

        $ti = DB::transaction(function () use ($validated, $lineData, $totalQty) {
            $ti = TransferIn::create($validated);

            foreach ($lineData as $line) {
                $ti->items()->create($line);
            }

            $ti->update(['doc_qty' => $totalQty]);

            return $ti;
        });

        return response()->json($ti->load('items'), 201);
    }

    /**
     * Create a transfer in pre-populated from a posted Transfer Out.
     */
    public function createFromTransferOut(int $toId, Request $request): JsonResponse
    {
        $to = TransferOut::with('items')->findOrFail($toId);

        if ($to->doc_status_name !== 'POSTED') {
            return response()->json(['message' => 'Transfer out must be POSTED.'], 422);
        }

        $userId = $request->user()?->id;

        $ti = DB::transaction(function () use ($to, $userId) {
            $totalQty = 0;

            $ti = TransferIn::create([
                'doc_date' => now()->toDateString(),
                'location' => $to->location,
                'supplier_id' => $to->supplier_id,
                'branch_id' => $to->branch_id,
                'branch_location' => $to->branch_location,
                'remarks' => $to->remarks,
                'transfer_out_no' => $to->id,
                'transfer_out_date' => $to->doc_date,
                'doc_status_id' => DocStatus::idFor('OPEN'),
                'created_by' => $userId,
            ]);

            foreach ($to->items as $index => $toLine) {
                $ti->items()->create([
                    'line_number' => $index + 1,
                    'item_id' => $toLine->item_id,
                    'item_description' => $toLine->item_description ?? null,
                    'qty' => $toLine->qty,
                    'uom' => $toLine->uom,
                    'conversion' => $toLine->conversion ?? 1,
                ]);
                $totalQty += (float) ($toLine->qty ?? 0);
            }

            $ti->update(['doc_qty' => $totalQty]);

            return $ti;
        });

        return response()->json($ti->load('items'), 201);
    }

    public function update(Request $request, int $id): JsonResponse
    {
        $ti = TransferIn::findOrFail($id);
        if ($ti->doc_status_name !== 'OPEN') {
            return response()->json(['message' => 'Only OPEN transfer ins can be edited.'], 422);
        }

        if ($conflict = $this->detectUpdateConflicts($request, $ti, array_keys($this->headerRules(true)))) {
            return $conflict;
        }

        $validated = $request->validate($this->headerRules(true));
        $validated['updated_by'] = $request->user()?->id;

        DB::transaction(function () use ($ti, $validated, $request) {
            if ($request->has('items')) {
                $request->validate([
                    'items' => ['array', 'min:1'],
                    'items.*.qty' => ['required', 'numeric', 'gt:0'],
                ]);

                [$lineData, $totalQty] = $this->buildLines($request->input('items'));

                // Diff/upsert by item+uom so per-line edits are audited and ids
                // stay stable (see DiffsLineItems).
                $clientIds = array_map(fn ($l) => $l['id'] ?? null, $request->input('items'));
                $this->upsertLines(
                    $ti->items(),
                    $lineData,
                    $clientIds,
                    fn ($a) => ($a['item_id'] ?? '').'|'.($a['uom'] ?? ''),
                );

                $validated['doc_qty'] = $totalQty;
            }

            $ti->update($validated);
        });

        EntityChanged::dispatch(self::ENDPOINT, $ti->id, 'updated');

        return response()->json($ti->fresh()->load(self::detailRelations()));
    }

    public function post(int $id, Request $request): JsonResponse
    {
        $ti = TransferIn::findOrFail($id);

        try {
            $ti = TransferInPostService::post($ti, $request->user()?->id);
        } catch (\RuntimeException $e) {
            return response()->json(['message' => $e->getMessage()], 422);
        }

        $ti->logAuditAction('posted', ['doc_status' => 'OPEN'], ['doc_status' => 'POSTED']);

        EntityChanged::dispatch(self::ENDPOINT, $ti->id, 'posted');

        return response()->json($ti->load('items'));
    }

    public function unpost(int $id, Request $request): JsonResponse
    {
        $request->validate(['unposted_reason' => ['required', 'string', 'max:30']]);

        $ti = TransferIn::findOrFail($id);

        try {
            $ti = TransferInUnpostService::unpost($ti, $request->input('unposted_reason'), $request->user()?->id);
        } catch (\RuntimeException $e) {
            return response()->json(['message' => $e->getMessage()], 422);
        }

        EntityChanged::dispatch(self::ENDPOINT, $ti->id, 'unposted');

        return response()->json($ti->fresh()->load(self::detailRelations()));
    }

    public function print(int $id, Request $request): Response|JsonResponse
    {
        $ti = TransferIn::findOrFail($id);
        $status = $ti->doc_status_name;

        if (! in_array($status, ['POSTED', 'PRINTED'], true)) {
            return response()->json(['message' => 'Only POSTED transfer ins can be printed.'], 422);
        }

        $action = $ti->lastAuditedAt('printed') ? 'reprinted' : 'printed';

        if ($status !== 'PRINTED') {
            $ti->update([
                'doc_status_id' => DocStatus::idFor('PRINTED'),
                'updated_by' => $request->user()?->id,
            ]);
            $ti->logAuditAction($action, ['doc_status' => $status], ['doc_status' => 'PRINTED']);
        } else {
            $ti->logAuditAction($action);
        }

        EntityChanged::dispatch(self::ENDPOINT, $ti->id, 'updated');

        return self::pdfResponse(TransferInPdfService::generate($ti->fresh()), $ti->id);
    }

    public function cancel(int $id, Request $request): JsonResponse
    {
        $request->validate(['cancelled_reason' => ['required', 'string', 'max:30']]);
        $ti = TransferIn::findOrFail($id);
        if ($ti->doc_status_name !== 'OPEN') {
            return response()->json(['message' => 'Only OPEN transfer ins can be cancelled.'], 422);
        }
        $ti->update([
            'doc_status_id' => DocStatus::idFor('CANCELLED'),
            'cancelled_reason' => $request->input('cancelled_reason'),
            'updated_by' => $request->user()?->id,
        ]);

        $ti->logAuditAction(
            'cancelled',
            ['doc_status' => 'OPEN'],
            ['doc_status' => 'CANCELLED'],
            ['reason' => $request->input('cancelled_reason')],
        );

        EntityChanged::dispatch(self::ENDPOINT, $ti->id, 'cancelled');

        return response()->json($ti->fresh()->load('items'));
    }

    public function destroy(int $id): JsonResponse
    {
        $ti = TransferIn::findOrFail($id);
        if ($ti->doc_status_name !== 'OPEN') {
            return response()->json(['message' => 'Only OPEN transfer ins can be deleted.'], 422);
        }
        $ti->delete();

        EntityChanged::dispatch(self::ENDPOINT, $ti->id, 'deleted');

        return response()->json(null, 204);
    }

    public function auditTrails(int $id): JsonResponse
    {
        $transferIn = TransferIn::findOrFail($id);
        $transferIn->load('creator:id,name,code');

        $columns = ['id', 'user_id', 'action', 'old_values', 'new_values', 'metadata', 'created_at', 'auditable_type', 'auditable_id'];

        $parentEvents = $transferIn->auditTrails()->with('user:id,name')->get($columns);

        // Line-item audits live on the TransferInItem morph. Match surviving
        // lines by auditable_id (an `updated` event only snapshots the changed
        // columns — not the unchanged transfer_in_id — so a JSON lookup alone
        // misses edits), and deleted lines (whose id is gone) by the JSON
        // transfer_in_id that created/deleted snapshots carry.
        $itemIds = $transferIn->items()->pluck('id');

        $itemEvents = AuditTrail::query()
            ->with('user:id,name')
            ->where('auditable_type', (new TransferInItem)->getMorphClass())
            ->where(function ($q) use ($id, $itemIds) {
                $q->whereIn('auditable_id', $itemIds)
                    ->orWhereRaw("(new_values->>'transfer_in_id')::int = ?", [$id])
                    ->orWhereRaw("(old_values->>'transfer_in_id')::int = ?", [$id]);
            })
            ->get($columns);

        $events = $parentEvents->concat($itemEvents)
            ->sortByDesc(fn ($e) => [$e->created_at->getTimestamp(), $e->id])
            ->values();

        return response()->json([
            'creator' => $transferIn->creator,
            'created_at' => $transferIn->created_at,
            'updated_at' => $transferIn->updated_at,
            'events' => $events,
        ]);
    }

    private function headerRules(bool $isUpdate = false): array
    {
        return [
            'doc_date' => [$isUpdate ? 'sometimes' : 'required', 'date'],
            'location' => ['nullable', 'in:STOCKROOM,SELLING AREA,BAD ORDER'],
            // The party the stock goes to / comes from. A supplier (legacy's
            // "branch" was the supplier list — TTO1 #3368 is V37 BEVI ASIA
            // PACIFIC), or a branch for the company warehouse and the rest.
            'supplier_id' => ['nullable', 'integer', 'exists:suppliers,id'],
            'branch_id' => ['nullable', 'integer', 'exists:branches,id'],
            'branch_location' => ['nullable', 'string', 'max:20'],
            'ref_no' => ['nullable', 'string', 'max:15'],
            'ref_date' => ['nullable', 'date'],
            'remarks' => ['nullable', 'string', 'max:100'],
        ];
    }
}
