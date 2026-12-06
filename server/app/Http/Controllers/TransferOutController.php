<?php

namespace App\Http\Controllers;

use App\Events\EntityChanged;
use App\Http\Controllers\Concerns\DiffsLineItems;
use App\Http\Controllers\Concerns\ResolvesConcurrentUpdate;
use App\Models\AuditTrail;
use App\Models\DocStatus;
use App\Models\TransferOut;
use App\Models\TransferOutItem;
use App\Services\TransferOutPdfService;
use App\Services\TransferOutPostService;
use App\Services\TransferOutUnpostService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\DB;

class TransferOutController extends Controller
{
    use DiffsLineItems;
    use ResolvesConcurrentUpdate;

    private const ENDPOINT = 'transfer-outs';

    /** Single source of truth for detail-payload eager loads. */
    public static function detailRelations(): array
    {
        return ['items', 'creator:id,name', 'supplier:id,code,name', 'branch:id,code,name'];
    }

    private static function pdfResponse(string $content, int|string $id): Response
    {
        return response($content, 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => "inline; filename=\"TO-{$id}.pdf\"",
        ]);
    }

    /**
     * Build transfer-out line attributes from a payload. A transfer out is a
     * stock-OUT move, so lines carry no pricing/discounts — the only running
     * totals are quantity (and an informational amount).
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
        $query = TransferOut::with(['supplier:id,code,name', 'branch:id,code,name']);

        if ($search = $request->input('search')) {
            $query->where(function ($q) use ($search) {
                $q->where('transfer_outs.id', 'like', "%{$search}%")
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
        $to = TransferOut::with(self::detailRelations())->findOrFail($id);

        return response()->json($to);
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
            'items.*.item_price' => ['nullable', 'numeric', 'min:0'],
        ]);

        $validated['doc_status_id'] = DocStatus::idFor('OPEN');
        $validated['created_by'] = $request->user()?->id;

        [$lineData, $totalAmount, $totalQty] = $this->buildLines($request->input('items'));

        $to = DB::transaction(function () use ($validated, $lineData, $totalAmount, $totalQty) {
            $to = TransferOut::create($validated);

            foreach ($lineData as $line) {
                $to->items()->create($line);
            }

            $to->update([
                'doc_price' => $totalAmount,
                'doc_price_vat' => round($totalAmount - ($totalAmount / 1.12), 2),
                'doc_qty' => $totalQty,
            ]);

            return $to;
        });

        return response()->json($to->load('items'), 201);
    }

    public function update(Request $request, int $id): JsonResponse
    {
        $to = TransferOut::findOrFail($id);
        if ($to->doc_status_name !== 'OPEN') {
            return response()->json(['message' => 'Only OPEN transfer outs can be edited.'], 422);
        }

        if ($conflict = $this->detectUpdateConflicts($request, $to, array_keys($this->headerRules(true)))) {
            return $conflict;
        }

        $validated = $request->validate($this->headerRules(true));
        $validated['updated_by'] = $request->user()?->id;

        DB::transaction(function () use ($to, $validated, $request) {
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
                    $to->items(),
                    $lineData,
                    $clientIds,
                    fn ($a) => ($a['item_id'] ?? '').'|'.($a['uom'] ?? ''),
                );

                $validated['doc_price'] = $totalAmount;
                $validated['doc_price_vat'] = round($totalAmount - ($totalAmount / 1.12), 2);
                $validated['doc_qty'] = $totalQty;
            }

            $to->update($validated);
        });

        EntityChanged::dispatch(self::ENDPOINT, $to->id, 'updated');

        return response()->json($to->fresh()->load(self::detailRelations()));
    }

    public function post(int $id, Request $request): JsonResponse
    {
        $to = TransferOut::findOrFail($id);

        try {
            $to = TransferOutPostService::post($to, $request->user()?->id);
        } catch (\RuntimeException $e) {
            return response()->json(['message' => $e->getMessage()], 422);
        }

        $to->logAuditAction('posted', ['doc_status' => 'OPEN'], ['doc_status' => 'POSTED']);

        EntityChanged::dispatch(self::ENDPOINT, $to->id, 'posted');

        return response()->json($to->load('items'));
    }

    public function unpost(int $id, Request $request): JsonResponse
    {
        $request->validate(['unposted_reason' => ['required', 'string', 'max:30']]);

        $to = TransferOut::findOrFail($id);

        try {
            $to = TransferOutUnpostService::unpost($to, $request->input('unposted_reason'), $request->user()?->id);
        } catch (\RuntimeException $e) {
            return response()->json(['message' => $e->getMessage()], 422);
        }

        EntityChanged::dispatch(self::ENDPOINT, $to->id, 'unposted');

        return response()->json($to->fresh()->load(self::detailRelations()));
    }

    public function print(int $id, Request $request): Response|JsonResponse
    {
        $to = TransferOut::findOrFail($id);
        $status = $to->doc_status_name;

        if (! in_array($status, ['POSTED', 'PRINTED'], true)) {
            return response()->json(['message' => 'Only POSTED transfer outs can be printed.'], 422);
        }

        $action = $to->lastAuditedAt('printed') ? 'reprinted' : 'printed';

        if ($status !== 'PRINTED') {
            $to->update([
                'doc_status_id' => DocStatus::idFor('PRINTED'),
                'updated_by' => $request->user()?->id,
            ]);
            $to->logAuditAction($action, ['doc_status' => $status], ['doc_status' => 'PRINTED']);
        } else {
            $to->logAuditAction($action);
        }

        EntityChanged::dispatch(self::ENDPOINT, $to->id, 'updated');

        return self::pdfResponse(TransferOutPdfService::generate($to->fresh()), $to->id);
    }

    public function cancel(int $id, Request $request): JsonResponse
    {
        $request->validate(['cancelled_reason' => ['required', 'string', 'max:30']]);
        $to = TransferOut::findOrFail($id);
        if ($to->doc_status_name !== 'OPEN') {
            return response()->json(['message' => 'Only OPEN transfer outs can be cancelled.'], 422);
        }
        $to->update([
            'doc_status_id' => DocStatus::idFor('CANCELLED'),
            'cancelled_reason' => $request->input('cancelled_reason'),
            'updated_by' => $request->user()?->id,
        ]);

        $to->logAuditAction(
            'cancelled',
            ['doc_status' => 'OPEN'],
            ['doc_status' => 'CANCELLED'],
            ['reason' => $request->input('cancelled_reason')],
        );

        EntityChanged::dispatch(self::ENDPOINT, $to->id, 'cancelled');

        return response()->json($to->fresh()->load('items'));
    }

    public function destroy(int $id): JsonResponse
    {
        $to = TransferOut::findOrFail($id);
        if ($to->doc_status_name !== 'OPEN') {
            return response()->json(['message' => 'Only OPEN transfer outs can be deleted.'], 422);
        }
        $to->delete();

        EntityChanged::dispatch(self::ENDPOINT, $to->id, 'deleted');

        return response()->json(null, 204);
    }

    public function auditTrails(int $id): JsonResponse
    {
        $transferOut = TransferOut::findOrFail($id);
        $transferOut->load('creator:id,name,code');

        $columns = ['id', 'user_id', 'action', 'old_values', 'new_values', 'metadata', 'created_at', 'auditable_type', 'auditable_id'];

        $parentEvents = $transferOut->auditTrails()->with('user:id,name')->get($columns);

        // Line-item audits live on the TransferOutItem morph. Match surviving
        // lines by auditable_id (an `updated` event only snapshots the changed
        // columns — not the unchanged transfer_out_id — so a JSON lookup alone
        // misses edits), and deleted lines (whose id is gone) by the JSON
        // transfer_out_id that created/deleted snapshots carry.
        $itemIds = $transferOut->items()->pluck('id');

        $itemEvents = AuditTrail::query()
            ->with('user:id,name')
            ->where('auditable_type', (new TransferOutItem)->getMorphClass())
            ->where(function ($q) use ($id, $itemIds) {
                $q->whereIn('auditable_id', $itemIds)
                    ->orWhereRaw("(new_values->>'transfer_out_id')::int = ?", [$id])
                    ->orWhereRaw("(old_values->>'transfer_out_id')::int = ?", [$id]);
            })
            ->get($columns);

        $events = $parentEvents->concat($itemEvents)
            ->sortByDesc(fn ($e) => [$e->created_at->getTimestamp(), $e->id])
            ->values();

        return response()->json([
            'creator' => $transferOut->creator,
            'created_at' => $transferOut->created_at,
            'updated_at' => $transferOut->updated_at,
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
