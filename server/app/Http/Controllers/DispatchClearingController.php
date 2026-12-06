<?php

namespace App\Http\Controllers;

use App\Events\EntityChanged;
use App\Http\Controllers\Concerns\ResolvesConcurrentUpdate;
use App\Models\AuditTrail;
use App\Models\CreditNote;
use App\Models\DispatchClearing;
use App\Models\DispatchClearingCreditNote;
use App\Models\DispatchClearingItem;
use App\Services\DispatchClearingFillService;
use App\Services\DispatchClearingPdfService;
use App\Services\DispatchClearingPostService;
use App\Services\DispatchClearingSurrenderService;
use App\Services\DispatchClearingUnpostService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\DB;

class DispatchClearingController extends Controller
{
    use ResolvesConcurrentUpdate;

    public function index(Request $request): JsonResponse
    {
        $query = DispatchClearing::with(['teamLeader:id,name,code']);

        if ($search = $request->input('search')) {
            $query->where(function ($q) use ($search) {
                $q->where('id', 'ilike', "%{$search}%")
                    ->orWhere('id', 'ilike', "%{$search}%")
                    ->orWhere('wrr_doc', 'ilike', "%{$search}%")
                    ->orWhere('team_lead_name', 'ilike', "%{$search}%");
            });
        }

        if ($request->filled('status')) {
            $statuses = explode(',', $request->input('status'));
            $query->where(function ($q) use ($statuses) {
                foreach ($statuses as $status) {
                    $q->orWhere(function ($sub) use ($status) {
                        match ($status) {
                            'OPEN' => $sub->unposted()->whereNull('cancelled_reason'),
                            'POSTED' => $sub->posted()->whereNull('cancelled_reason'),
                            'CANCELLED' => $sub->whereNotNull('cancelled_reason'),
                            default => null,
                        };
                    });
                }
            });
        }

        if ($request->filled('team_lead_id')) {
            $query->where('team_lead_id', $request->input('team_lead_id'));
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

        $sortableColumns = ['id', 'doc_date', 'delivery_date', 'wrr_doc', 'rs_doc', 'team_lead_name', 'amount_wrr', 'amount_rs', 'amount_ar', 'offset_total'];

        if (in_array($sortBy, $sortableColumns)) {
            $query->orderByNullsLast($sortBy, $sortDirection);
        } else {
            $query->orderByNullsLast('id', $sortDirection);
        }

        return response()->json($query->paginate($perPage));
    }

    public function show(int $id): JsonResponse
    {
        $dc = DispatchClearing::with(self::detailRelations())->findOrFail($id);

        return response()->json(self::detail($dc));
    }

    /**
     * Create a dispatch clearing for a WRR (+ optional remittance slip) and
     * auto-fill its reconciliation lines from the WRR documents.
     */
    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate($this->headerRules());

        // One clearing per WRR — block if the WRR already has a live clearing.
        if (DispatchClearing::where('wrr_doc', $validated['wrr_doc'])->whereNull('cancelled_reason')->exists()) {
            return response()->json(['message' => "WRR #{$validated['wrr_doc']} already has a dispatch clearing."], 422);
        }

        $validated['created_by'] = $request->user()?->id;

        try {
            $dc = DB::transaction(function () use ($validated, $request) {
                $dc = DispatchClearing::create($validated);

                return DispatchClearingFillService::fill($dc, $request->user()?->id);
            });
        } catch (\RuntimeException $e) {
            return response()->json(['message' => $e->getMessage()], 422);
        }

        EntityChanged::dispatch('dispatch-clearings', $dc->id, 'created');

        return response()->json(self::detail($dc), 201);
    }

    /**
     * Tag one invoice as A/R, or settle it again — the officer's call on which
     * invoice carries a remittance shortfall (legacy "Tag AR"). OPEN only.
     */
    public function tagAr(int $id, int $line, Request $request): JsonResponse
    {
        $request->validate(['ar' => ['required', 'boolean']]);

        $dc = DispatchClearing::findOrFail($id);
        $item = DispatchClearingItem::findOrFail($line);

        try {
            $dc = DispatchClearingFillService::tagAr($dc, $item, $request->boolean('ar'), $request->user()?->id);
        } catch (\RuntimeException $e) {
            return response()->json(['message' => $e->getMessage()], 422);
        }

        EntityChanged::dispatch('dispatch-clearings', $dc->id, 'updated');

        return response()->json(self::detail($dc));
    }

    /** Re-run the fill (rebuild lines + totals from the WRR/RS). OPEN only. */
    public function fill(int $id, Request $request): JsonResponse
    {
        $dc = DispatchClearing::findOrFail($id);

        try {
            $dc = DispatchClearingFillService::fill($dc, $request->user()?->id);
        } catch (\RuntimeException $e) {
            return response()->json(['message' => $e->getMessage()], 422);
        }

        EntityChanged::dispatch('dispatch-clearings', $dc->id, 'updated');

        return response()->json(self::detail($dc));
    }

    public function update(Request $request, int $id): JsonResponse
    {
        $dc = DispatchClearing::findOrFail($id);

        if ($dc->status !== 'OPEN') {
            return response()->json(['message' => 'Only OPEN dispatch clearings can be edited.'], 422);
        }

        // wrr_doc/rs_doc are locked post-fill (changing them would orphan lines);
        // only header metadata is editable.
        $rules = [
            'doc_date' => ['sometimes', 'date'],
            'delivery_date' => ['nullable', 'date'],
            'location' => ['nullable', 'in:STOCKROOM,SELLING AREA'],
            'charge_doc' => ['nullable', 'integer'],
            'team_lead_id' => ['sometimes', 'integer', 'exists:team_leaders,id'],
        ];

        // Header-only update — reconciliation lines are filled from the WRR, never
        // edited here, so guard the editable header fields only (no items key).
        if ($conflict = $this->detectUpdateConflicts($request, $dc, array_keys($rules), [])) {
            return $conflict;
        }

        $validated = $request->validate($rules);
        $validated['updated_by'] = $request->user()?->id;

        $dc->update($validated);

        EntityChanged::dispatch('dispatch-clearings', $dc->id, 'updated');

        return response()->json(self::detail($dc->fresh()));
    }

    public function post(int $id, Request $request): JsonResponse
    {
        $dc = DispatchClearing::findOrFail($id);

        try {
            $dc = DispatchClearingPostService::post($dc, $request->user()?->id);
        } catch (\RuntimeException $e) {
            return response()->json(['message' => $e->getMessage()], 422);
        }

        EntityChanged::dispatch('dispatch-clearings', $dc->id, 'updated');

        return response()->json(self::detail($dc));
    }

    public function unpost(int $id, Request $request): JsonResponse
    {
        $request->validate(['unposted_reason' => ['required', 'string', 'max:30']]);
        $dc = DispatchClearing::findOrFail($id);

        try {
            $dc = DispatchClearingUnpostService::unpost($dc, $request->input('unposted_reason'), $request->user()?->id);
        } catch (\RuntimeException $e) {
            return response()->json(['message' => $e->getMessage()], 422);
        }

        EntityChanged::dispatch('dispatch-clearings', $dc->id, 'updated');

        return response()->json(self::detail($dc));
    }

    /** Surrender the clearing's AR invoices to the collection queue. */
    public function surrender(int $id, Request $request): JsonResponse
    {
        $request->validate(['ar_code' => ['required', 'string', 'exists:ar_codes,code']]);
        $dc = DispatchClearing::findOrFail($id);

        try {
            $dc = DispatchClearingSurrenderService::surrender($dc, $request->input('ar_code'), $request->user()?->id);
        } catch (\RuntimeException $e) {
            return response()->json(['message' => $e->getMessage()], 422);
        }

        EntityChanged::dispatch('dispatch-clearings', $dc->id, 'updated');

        return response()->json(self::detail($dc));
    }

    public function unsurrender(int $id, Request $request): JsonResponse
    {
        $dc = DispatchClearing::findOrFail($id);

        try {
            $dc = DispatchClearingSurrenderService::unsurrender($dc, $request->user()?->id);
        } catch (\RuntimeException $e) {
            return response()->json(['message' => $e->getMessage()], 422);
        }

        EntityChanged::dispatch('dispatch-clearings', $dc->id, 'updated');

        return response()->json(self::detail($dc));
    }

    public function cancel(int $id, Request $request): JsonResponse
    {
        $request->validate(['cancelled_reason' => ['required', 'string', 'max:30']]);
        $dc = DispatchClearing::findOrFail($id);

        if ($dc->status !== 'OPEN') {
            return response()->json(['message' => 'Only OPEN dispatch clearings can be cancelled. Unpost first if POSTED.'], 422);
        }

        $dc->update([
            'cancelled_reason' => $request->input('cancelled_reason'),
            'updated_by' => $request->user()?->id,
        ]);
        $dc->logAuditAction('cancelled', ['status' => 'OPEN'], ['status' => 'CANCELLED'], ['reason' => $request->input('cancelled_reason')]);

        EntityChanged::dispatch('dispatch-clearings', $dc->id, 'updated');

        return response()->json(self::detail($dc->fresh()));
    }

    public function destroy(int $id): JsonResponse
    {
        $dc = DispatchClearing::findOrFail($id);

        if ($dc->status !== 'OPEN') {
            return response()->json(['message' => 'Only OPEN dispatch clearings can be deleted.'], 422);
        }

        $dc->delete();

        return response()->json(null, 204);
    }

    /** The customer's credit notes with a balance left for this invoice (legacy "Select CN"). */
    public function applicableCreditNotes(int $id, int $line): JsonResponse
    {
        $dc = DispatchClearing::findOrFail($id);
        $item = DispatchClearingItem::where('dispatch_clearing_id', $dc->id)->findOrFail($line);

        return response()->json(['data' => DispatchClearingFillService::applicableCreditNotes($item)]);
    }

    /** Apply a credit note to an invoice on the clearing (legacy "Assign CN"). OPEN only. */
    public function applyCreditNote(int $id, int $line, Request $request): JsonResponse
    {
        $validated = $request->validate([
            'credit_note_id' => ['required', 'integer', 'exists:credit_notes,id'],
            'amount' => ['nullable', 'numeric', 'gt:0'],
        ]);

        $dc = DispatchClearing::findOrFail($id);
        $item = DispatchClearingItem::findOrFail($line);
        $cn = CreditNote::findOrFail($validated['credit_note_id']);

        try {
            $dc = DispatchClearingFillService::applyCreditNote(
                $dc, $item, $cn, isset($validated['amount']) ? (float) $validated['amount'] : null, $request->user()?->id,
            );
        } catch (\RuntimeException $e) {
            return response()->json(['message' => $e->getMessage()], 422);
        }

        EntityChanged::dispatch('dispatch-clearings', $dc->id, 'updated');

        return response()->json(self::detail($dc));
    }

    /** Take an applied credit note back off its invoice. OPEN only. */
    public function unapplyCreditNote(int $id, int $line, Request $request): JsonResponse
    {
        $request->validate(['application_id' => ['required', 'integer']]);

        $dc = DispatchClearing::findOrFail($id);
        $application = DispatchClearingCreditNote::where('dispatch_clearing_item_id', $line)
            ->findOrFail($request->integer('application_id'));

        try {
            $dc = DispatchClearingFillService::unapplyCreditNote($dc, $application, $request->user()?->id);
        } catch (\RuntimeException $e) {
            return response()->json(['message' => $e->getMessage()], 422);
        }

        EntityChanged::dispatch('dispatch-clearings', $dc->id, 'updated');

        return response()->json(self::detail($dc));
    }

    /**
     * The DISPATCH CLEARING SUMMARY. Legacy printed on save, so an OPEN
     * clearing prints too; only a cancelled one does not. A second print
     * announces itself as a reprint on the document.
     */
    public function print(int $id, Request $request): Response|JsonResponse
    {
        $dc = DispatchClearing::findOrFail($id);

        if ($dc->status === 'CANCELLED') {
            return response()->json(['message' => 'A cancelled dispatch clearing cannot be printed.'], 422);
        }

        $dc->logAuditAction($dc->lastAuditedAt('printed') ? 'reprinted' : 'printed');

        return response(DispatchClearingPdfService::generate($dc), 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => "inline; filename=\"DC-{$dc->id}.pdf\"",
        ]);
    }

    public function auditTrails(int $id): JsonResponse
    {
        $dc = DispatchClearing::findOrFail($id);
        $dc->load('creator:id,name,code');

        $columns = ['id', 'user_id', 'action', 'old_values', 'new_values', 'metadata', 'created_at', 'auditable_type', 'auditable_id'];

        $parentEvents = $dc->auditTrails()->with('user:id,name')->get($columns);

        // Match surviving line events by auditable_id (an `updated` snapshot only
        // carries changed columns, not the FK) and deleted lines by the JSON FK.
        $itemIds = $dc->items()->pluck('id');
        $itemEvents = AuditTrail::query()
            ->with('user:id,name')
            ->where('auditable_type', (new DispatchClearingItem)->getMorphClass())
            ->where(function ($q) use ($id, $itemIds) {
                $q->whereIn('auditable_id', $itemIds)
                    ->orWhereRaw("(new_values->>'dispatch_clearing_id')::int = ?", [$id])
                    ->orWhereRaw("(old_values->>'dispatch_clearing_id')::int = ?", [$id]);
            })
            ->get($columns);

        $events = $parentEvents->concat($itemEvents)
            ->sortByDesc(fn ($e) => [$e->created_at->getTimestamp(), $e->id])
            ->values();

        return response()->json([
            'creator' => $dc->creator,
            'created_at' => $dc->created_at,
            'updated_at' => $dc->updated_at,
            'events' => $events,
        ]);
    }

    private static function detailRelations(): array
    {
        return [
            'items',
            // The credit notes behind each line's cn_amount, for the page and the print.
            'items.creditNotes.creditNote:id,legacy_doc_no,credit_date,total_amount',
            'teamLeader:id,name,code',
            'wrr:id',
            'remittance:id',
        ];
    }

    /** Load the detail relations + append the AR-surrender flag for the SPA. */
    private static function detail(DispatchClearing $dc): DispatchClearing
    {
        return $dc->load(self::detailRelations())->append('is_surrendered');
    }

    private function headerRules(): array
    {
        return [
            'doc_date' => ['required', 'date'],
            'delivery_date' => ['nullable', 'date'],
            'location' => ['nullable', 'in:STOCKROOM,SELLING AREA'],
            'wrr_doc' => ['required', 'integer'],
            // Every WRR goes through the cashier on a remittance slip, even for
            // zero — the RS amount is what the clearing applies (fill engine).
            'rs_doc' => ['required', 'integer', 'exists:payment_remittances,id'],
            'charge_doc' => ['nullable', 'integer'],
            'team_lead_id' => ['required', 'integer', 'exists:team_leaders,id'],
        ];
    }
}
