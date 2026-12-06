<?php

namespace App\Http\Controllers;

use App\Events\EntityChanged;
use App\Http\Controllers\Concerns\DiffsLineItems;
use App\Http\Controllers\Concerns\ResolvesConcurrentUpdate;
use App\Models\AuditTrail;
use App\Models\DocStatus;
use App\Models\MiscStockOut;
use App\Models\MiscStockOutItem;
use App\Services\MiscStockOutPdfService;
use App\Services\MiscStockOutPostService;
use App\Services\MiscStockOutUnpostService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\DB;

class MiscStockOutController extends Controller
{
    use DiffsLineItems;
    use ResolvesConcurrentUpdate;

    private const ENDPOINT = 'misc-stock-outs';

    /** Single source of truth for detail-payload eager loads. */
    public static function detailRelations(): array
    {
        return ['items', 'creator:id,name'];
    }

    private static function pdfResponse(string $content, int|string $id): Response
    {
        return response($content, 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => "inline; filename=\"MSO-{$id}.pdf\"",
        ]);
    }

    /**
     * Build misc-stock-out line attributes from a payload. A misc stock out is a
     * location-only stock removal, so lines carry no pricing/discounts — the only
     * running totals are quantity (and an informational amount).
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
        $query = MiscStockOut::query();

        if ($search = $request->input('search')) {
            $query->where(function ($q) use ($search) {
                $q->where('misc_stock_outs.id', 'like', "%{$search}%")
                    ->orWhere('misc_stock_outs.id', 'like', "%{$search}%");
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
        $mso = MiscStockOut::with(['items'])->findOrFail($id);

        return response()->json($mso);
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

        $mso = DB::transaction(function () use ($validated, $lineData, $totalAmount, $totalQty) {
            $mso = MiscStockOut::create($validated);

            foreach ($lineData as $line) {
                $mso->items()->create($line);
            }

            $mso->update([
                'doc_price' => $totalAmount,
                'doc_price_vat' => round($totalAmount - ($totalAmount / 1.12), 2),
                'doc_qty' => $totalQty,
            ]);

            return $mso;
        });

        return response()->json($mso->load('items'), 201);
    }

    public function update(Request $request, int $id): JsonResponse
    {
        $mso = MiscStockOut::findOrFail($id);
        if ($mso->doc_status_name !== 'OPEN') {
            return response()->json(['message' => 'Only OPEN misc stock out documents can be edited.'], 422);
        }

        if ($conflict = $this->detectUpdateConflicts($request, $mso, array_keys($this->headerRules(true)))) {
            return $conflict;
        }

        $validated = $request->validate($this->headerRules(true));
        $validated['updated_by'] = $request->user()?->id;

        DB::transaction(function () use ($mso, $validated, $request) {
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
                    $mso->items(),
                    $lineData,
                    $clientIds,
                    fn ($a) => ($a['item_id'] ?? '').'|'.($a['uom'] ?? ''),
                );

                $validated['doc_price'] = $totalAmount;
                $validated['doc_price_vat'] = round($totalAmount - ($totalAmount / 1.12), 2);
                $validated['doc_qty'] = $totalQty;
            }

            $mso->update($validated);
        });

        EntityChanged::dispatch(self::ENDPOINT, $mso->id, 'updated');

        return response()->json($mso->fresh()->load(self::detailRelations()));
    }

    public function post(int $id, Request $request): JsonResponse
    {
        $mso = MiscStockOut::findOrFail($id);

        try {
            $mso = MiscStockOutPostService::post($mso, $request->user()?->id);
        } catch (\RuntimeException $e) {
            return response()->json(['message' => $e->getMessage()], 422);
        }

        $mso->logAuditAction('posted', ['doc_status' => 'OPEN'], ['doc_status' => 'POSTED']);

        EntityChanged::dispatch(self::ENDPOINT, $mso->id, 'posted');

        return response()->json($mso->load('items'));
    }

    public function unpost(int $id, Request $request): JsonResponse
    {
        $request->validate(['unposted_reason' => ['required', 'string', 'max:30']]);

        $mso = MiscStockOut::findOrFail($id);

        try {
            $mso = MiscStockOutUnpostService::unpost($mso, $request->input('unposted_reason'), $request->user()?->id);
        } catch (\RuntimeException $e) {
            return response()->json(['message' => $e->getMessage()], 422);
        }

        EntityChanged::dispatch(self::ENDPOINT, $mso->id, 'unposted');

        return response()->json($mso->fresh()->load(self::detailRelations()));
    }

    public function print(int $id, Request $request): Response|JsonResponse
    {
        $mso = MiscStockOut::findOrFail($id);
        $status = $mso->doc_status_name;

        if (! in_array($status, ['POSTED', 'PRINTED'], true)) {
            return response()->json(['message' => 'Only POSTED misc stock out documents can be printed.'], 422);
        }

        $action = $mso->lastAuditedAt('printed') ? 'reprinted' : 'printed';

        if ($status !== 'PRINTED') {
            $mso->update([
                'doc_status_id' => DocStatus::idFor('PRINTED'),
                'updated_by' => $request->user()?->id,
            ]);
            $mso->logAuditAction($action, ['doc_status' => $status], ['doc_status' => 'PRINTED']);
        } else {
            $mso->logAuditAction($action);
        }

        EntityChanged::dispatch(self::ENDPOINT, $mso->id, 'updated');

        return self::pdfResponse(MiscStockOutPdfService::generate($mso->fresh()), $mso->id);
    }

    public function cancel(int $id, Request $request): JsonResponse
    {
        $request->validate(['cancelled_reason' => ['required', 'string', 'max:30']]);
        $mso = MiscStockOut::findOrFail($id);
        if ($mso->doc_status_name !== 'OPEN') {
            return response()->json(['message' => 'Only OPEN misc stock out documents can be cancelled.'], 422);
        }
        $mso->update([
            'doc_status_id' => DocStatus::idFor('CANCELLED'),
            'cancelled_reason' => $request->input('cancelled_reason'),
            'updated_by' => $request->user()?->id,
        ]);

        $mso->logAuditAction(
            'cancelled',
            ['doc_status' => 'OPEN'],
            ['doc_status' => 'CANCELLED'],
            ['reason' => $request->input('cancelled_reason')],
        );

        EntityChanged::dispatch(self::ENDPOINT, $mso->id, 'cancelled');

        return response()->json($mso->fresh()->load('items'));
    }

    public function destroy(int $id): JsonResponse
    {
        $mso = MiscStockOut::findOrFail($id);
        if ($mso->doc_status_name !== 'OPEN') {
            return response()->json(['message' => 'Only OPEN misc stock out documents can be deleted.'], 422);
        }
        $mso->delete();

        EntityChanged::dispatch(self::ENDPOINT, $mso->id, 'deleted');

        return response()->json(null, 204);
    }

    public function auditTrails(int $id): JsonResponse
    {
        $miscStockOut = MiscStockOut::findOrFail($id);
        $miscStockOut->load('creator:id,name,code');

        $columns = ['id', 'user_id', 'action', 'old_values', 'new_values', 'metadata', 'created_at', 'auditable_type', 'auditable_id'];

        $parentEvents = $miscStockOut->auditTrails()->with('user:id,name')->get($columns);

        // Line-item audits live on the MiscStockOutItem morph. Match surviving
        // lines by auditable_id (an `updated` event only snapshots the changed
        // columns — not the unchanged misc_stock_out_id — so a JSON lookup alone
        // misses edits), and deleted lines (whose id is gone) by the JSON
        // misc_stock_out_id that created/deleted snapshots carry.
        $itemIds = $miscStockOut->items()->pluck('id');

        $itemEvents = AuditTrail::query()
            ->with('user:id,name')
            ->where('auditable_type', (new MiscStockOutItem)->getMorphClass())
            ->where(function ($q) use ($id, $itemIds) {
                $q->whereIn('auditable_id', $itemIds)
                    ->orWhereRaw("(new_values->>'misc_stock_out_id')::int = ?", [$id])
                    ->orWhereRaw("(old_values->>'misc_stock_out_id')::int = ?", [$id]);
            })
            ->get($columns);

        $events = $parentEvents->concat($itemEvents)
            ->sortByDesc(fn ($e) => [$e->created_at->getTimestamp(), $e->id])
            ->values();

        return response()->json([
            'creator' => $miscStockOut->creator,
            'created_at' => $miscStockOut->created_at,
            'updated_at' => $miscStockOut->updated_at,
            'events' => $events,
        ]);
    }

    private function headerRules(bool $isUpdate = false): array
    {
        return [
            'doc_date' => [$isUpdate ? 'sometimes' : 'required', 'date'],
            'location' => ['nullable', 'in:STOCKROOM,SELLING AREA'],
            'ref_no' => ['nullable', 'string', 'max:15'],
            'ref_date' => ['nullable', 'date'],
            'remarks' => ['nullable', 'string', 'max:100'],
        ];
    }
}
