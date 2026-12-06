<?php

namespace App\Http\Controllers;

use App\Events\EntityChanged;
use App\Http\Controllers\Concerns\DiffsLineItems;
use App\Http\Controllers\Concerns\ResolvesConcurrentUpdate;
use App\Models\CreditNote;
use App\Models\DocStatus;
use App\Models\PayStatus;
use App\Services\CreditNoteNumberService;
use App\Services\CreditNotePdfService;
use App\Services\CreditNotePostService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\DB;

class CreditNoteController extends Controller
{
    use DiffsLineItems;
    use ResolvesConcurrentUpdate;

    private const ENDPOINT = 'credit-notes';

    public function index(Request $request): JsonResponse
    {
        $query = CreditNote::query();

        if ($search = $request->input('search')) {
            $query->where(function ($q) use ($search) {
                $q->where('credit_notes.legacy_doc_no', 'ilike', "%{$search}%")
                    ->orWhere('credit_notes.customer_code', 'ilike', "%{$search}%")
                    ->orWhere('credit_notes.prepared_by', 'ilike', "%{$search}%");
            });
        }

        if ($request->filled('doc_status_id')) {
            $query->whereIn('doc_status_id', explode(',', $request->input('doc_status_id')));
        }
        if ($request->filled('pay_status_id')) {
            $query->whereIn('pay_status_id', explode(',', $request->input('pay_status_id')));
        }
        if ($request->filled('site_code')) {
            $query->whereIn('site_code', explode(',', $request->input('site_code')));
        }
        if ($request->filled('principal_code')) {
            $query->whereIn('principal_code', explode(',', $request->input('principal_code')));
        }
        if ($request->filled('date_from')) {
            $query->where('credit_date', '>=', $request->input('date_from'));
        }
        if ($request->filled('date_to')) {
            $query->where('credit_date', '<=', $request->input('date_to'));
        }

        $perPage = $request->input('per_page', 100);
        $sortBy = $request->input('sort_by', 'id');
        $sortDirection = in_array($request->input('sort_direction'), ['asc', 'desc']) ? $request->input('sort_direction') : 'desc';

        $sortable = ['id', 'credit_date', 'total_amount', 'legacy_doc_no', 'site_code', 'principal_code'];
        if ($sortBy === 'doc_status') {
            $query->orderByDocStatusWorkflow($sortDirection);
        } elseif ($sortBy === 'pay_status') {
            $query->orderByPayStatusWorkflow($sortDirection);
        } elseif ($sortBy === 'customer') {
            $query->leftJoin('cn_customers', 'credit_notes.customer_code', '=', 'cn_customers.legacy_code')
                ->orderByRaw("cn_customers.name {$sortDirection} nulls last")
                ->select('credit_notes.*');
        } elseif (in_array($sortBy, $sortable)) {
            $query->orderByNullsLast($sortBy, $sortDirection);
        } else {
            $query->orderByNullsLast('id', $sortDirection);
        }

        return response()->json($query->paginate($perPage));
    }

    public function show(int $id): JsonResponse
    {
        return response()->json(CreditNote::with(self::detailRelations())->findOrFail($id));
    }

    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate($this->headerRules());
        $this->validateItems($request);

        // A new credit note needs a site to draw its per-site number from
        // (legacy generates the code at save time via f_gen_credit_code).
        if (empty($validated['site_code'])) {
            return response()->json(['message' => 'A site_code is required to assign a credit-note number.'], 422);
        }

        $validated['doc_status_id'] = DocStatus::idFor('OPEN');
        $validated['pay_status_id'] = PayStatus::idFor('UNPAID');
        $validated['is_draft'] = 'YES';
        $validated['created_by'] = $request->user()?->id;

        try {
            $creditNote = DB::transaction(function () use ($validated, $request) {
                // Assign the per-site credit number, then write header + lines.
                $validated['legacy_doc_no'] = CreditNoteNumberService::next($validated['site_code']);
                $creditNote = CreditNote::create($validated);
                $this->syncItems($creditNote, $request);

                // Header total is server-computed from the line amounts (§9).
                $creditNote->total_amount = (float) $creditNote->items()->sum('amount');
                $creditNote->save();

                return $creditNote;
            });
        } catch (\RuntimeException $e) {
            return response()->json(['message' => $e->getMessage()], 422);
        }

        EntityChanged::dispatch(self::ENDPOINT, $creditNote->id, 'created');

        return response()->json($creditNote->fresh()->load(self::detailRelations()), 201);
    }

    public function update(Request $request, int $id): JsonResponse
    {
        $creditNote = CreditNote::findOrFail($id);

        if ($creditNote->doc_status_name !== 'OPEN') {
            return response()->json(['message' => 'Only OPEN credit notes can be edited.'], 422);
        }

        if ($conflict = $this->detectUpdateConflicts($request, $creditNote, array_keys($this->headerRules(true)))) {
            return $conflict;
        }

        $validated = $request->validate($this->headerRules(true));
        $validated['updated_by'] = $request->user()?->id;

        DB::transaction(function () use ($creditNote, $validated, $request) {
            $creditNote->update($validated);

            // Diff/upsert items (see DiffsLineItems) so the audit trail reflects
            // real per-line edits instead of delete-and-reinsert.
            if ($request->has('items')) {
                $this->validateItems($request);
                [$rows, $ids] = $this->mapItemLines($request->input('items', []));
                $this->upsertLines($creditNote->items(), $rows, $ids, fn ($a) => (string) ($a['sequence_no'] ?? ''));

                // Keep the header total in step with the line amounts (§9).
                $creditNote->total_amount = (float) $creditNote->items()->sum('amount');
                $creditNote->save();
            }
        });

        EntityChanged::dispatch(self::ENDPOINT, $creditNote->id, 'updated');

        return response()->json($creditNote->fresh()->load(self::detailRelations()));
    }

    public function post(int $id, Request $request): JsonResponse
    {
        $creditNote = CreditNote::findOrFail($id);

        try {
            $creditNote = CreditNotePostService::post($creditNote, $request->user()?->id);
        } catch (\RuntimeException $e) {
            return response()->json(['message' => $e->getMessage()], 422);
        }

        EntityChanged::dispatch(self::ENDPOINT, $creditNote->id, 'posted');

        return response()->json($creditNote->fresh()->load(self::detailRelations()));
    }

    public function unpost(int $id, Request $request): JsonResponse
    {
        $request->validate(['unposted_reason' => ['required', 'string', 'max:100']]);

        $creditNote = CreditNote::findOrFail($id);
        if ($creditNote->doc_status_name !== 'POSTED') {
            return response()->json(['message' => 'Only POSTED credit notes can be unposted.'], 422);
        }

        // Revert the finalize: back to an editable draft. printed_copy is a print
        // audit count and is intentionally left untouched.
        $creditNote->update([
            'doc_status_id' => DocStatus::idFor('OPEN'),
            'is_draft' => 'YES',
            'unposted_reason' => $request->input('unposted_reason'),
            'updated_by' => $request->user()?->id,
        ]);

        EntityChanged::dispatch(self::ENDPOINT, $creditNote->id, 'unposted');

        return response()->json($creditNote->fresh()->load(self::detailRelations()));
    }

    public function reprint(int $id, Request $request): JsonResponse
    {
        $creditNote = CreditNote::findOrFail($id);

        CreditNotePostService::reprint($creditNote, $request->user()?->id);

        EntityChanged::dispatch(self::ENDPOINT, $creditNote->id, 'reprinted');

        return response()->json($creditNote->fresh()->load(self::detailRelations()));
    }

    public function cancel(int $id, Request $request): JsonResponse
    {
        $request->validate(['cancelled_reason' => ['required', 'string', 'max:30']]);

        $creditNote = CreditNote::findOrFail($id);

        // Legacy cancels the note regardless of draft/finalized state (it only
        // blocks an already-cancelled note); reject only CANCELLED here.
        try {
            $creditNote = CreditNotePostService::cancel($creditNote, $request->input('cancelled_reason'), $request->user()?->id);
        } catch (\RuntimeException $e) {
            return response()->json(['message' => $e->getMessage()], 422);
        }

        EntityChanged::dispatch(self::ENDPOINT, $creditNote->id, 'cancelled');

        return response()->json($creditNote->fresh()->load(self::detailRelations()));
    }

    public function destroy(int $id): JsonResponse
    {
        $creditNote = CreditNote::findOrFail($id);

        if ($creditNote->doc_status_name !== 'OPEN') {
            return response()->json(['message' => 'Only OPEN credit notes can be deleted.'], 422);
        }

        $creditNote->delete();
        EntityChanged::dispatch(self::ENDPOINT, $id, 'deleted');

        return response()->json(null, 204);
    }

    /**
     * Render the credit-note PDF. Legacy-faithful: printing a draft finalizes it
     * (the legacy "print = post"); a posted note reprints within a 60-minute
     * window (open in dev), bumping printed_copy.
     */
    public function print(int $id, Request $request): Response|JsonResponse
    {
        $creditNote = CreditNote::findOrFail($id);
        $status = $creditNote->doc_status_name;
        $isDev = app()->environment('local', 'development');

        try {
            if ($status !== 'POSTED' && $status !== 'CANCELLED') {
                // Finalize then print, atomically.
                $pdf = DB::transaction(function () use ($creditNote, $request) {
                    $posted = CreditNotePostService::post($creditNote, $request->user()?->id);

                    return CreditNotePdfService::generate($posted->fresh());
                });
                EntityChanged::dispatch(self::ENDPOINT, $creditNote->id, 'posted');

                return self::pdfResponse($pdf, $creditNote->fresh()->legacy_doc_no ?? $id);
            }

            if ($status === 'POSTED') {
                $window = $isDev
                    || ($creditNote->lastAuditedAt('posted')?->diffInMinutes(now()) ?? PHP_INT_MAX) <= 60
                    || ($creditNote->lastAuditedAt('reprinted')?->diffInMinutes(now()) ?? PHP_INT_MAX) <= 60;

                if ($window) {
                    CreditNotePostService::reprint($creditNote, $request->user()?->id);
                    EntityChanged::dispatch(self::ENDPOINT, $creditNote->id, 'reprinted');

                    return self::pdfResponse(CreditNotePdfService::generate($creditNote->fresh()), $creditNote->legacy_doc_no ?? $id);
                }
            }
        } catch (\RuntimeException $e) {
            return response()->json(['message' => $e->getMessage()], 422);
        }

        if ($isDev) {
            return self::pdfResponse(CreditNotePdfService::generate($creditNote), $creditNote->legacy_doc_no ?? $id);
        }

        return response()->json(['message' => 'This credit note cannot be printed in its current state.'], 422);
    }

    private static function pdfResponse(string $content, int|string $id): Response
    {
        return response($content, 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => "inline; filename=\"CN-{$id}.pdf\"",
        ]);
    }

    /** Single source of truth for detail eager-loads. */
    public static function detailRelations(): array
    {
        return ['items', 'cnCustomer', 'site', 'principal', 'program', 'creator:id,name'];
    }

    private function headerRules(bool $isUpdate = false): array
    {
        $req = $isUpdate ? 'sometimes' : 'required';

        return [
            'credit_date' => [$req, 'date'],
            'doc_date' => ['nullable', 'date'],
            'legacy_doc_no' => ['nullable', 'string', 'max:40'],
            'customer_code' => ['nullable', 'string', 'max:30'],
            'total_amount' => ['nullable', 'numeric'],
            'site_code' => ['nullable', 'string', 'max:20'],
            'principal_code' => ['nullable', 'string', 'max:20'],
            'program_code' => ['nullable', 'string', 'max:40'],
            'prepared_by' => ['nullable', 'string'],
            'title_1' => ['nullable', 'string'],
            'title_2' => ['nullable', 'string'],
            'title_3' => ['nullable', 'string'],
            'title_4' => ['nullable', 'string'],
            'is_draft' => ['nullable', 'string', 'max:3'],
        ];
    }

    private function validateItems(Request $request): void
    {
        $request->validate([
            'items' => ['sometimes', 'array'],
            'items.*.id' => ['nullable', 'integer'],
            'items.*.sequence_no' => ['nullable', 'integer'],
            'items.*.credit_date' => ['nullable', 'date'],
            'items.*.description' => ['nullable', 'string'],
            'items.*.amount' => ['nullable', 'numeric'],
        ]);
    }

    private function syncItems(CreditNote $creditNote, Request $request): void
    {
        [$rows] = $this->mapItemLines($request->input('items', []));
        foreach ($rows as $row) {
            $creditNote->items()->create($row);
        }
    }

    /** @return array{0: array<int, array<string, mixed>>, 1: array<int, int|null>} */
    private function mapItemLines(array $lines): array
    {
        $rows = [];
        $ids = [];
        foreach ($lines as $index => $line) {
            $rows[] = [
                'sequence_no' => $line['sequence_no'] ?? $index + 1,
                'credit_date' => $line['credit_date'] ?? null,
                'description' => $line['description'] ?? null,
                'amount' => $line['amount'] ?? null,
            ];
            $ids[] = $line['id'] ?? null;
        }

        return [$rows, $ids];
    }

    /**
     * Audit history for a credit note — creator + timestamps + the status-change
     * event trail (posted/reprinted/cancelled), fetched lazily by the detail page.
     */
    public function auditTrails(int $id): JsonResponse
    {
        $creditNote = CreditNote::findOrFail($id);
        $creditNote->load('creator:id,name');

        $events = $creditNote->auditTrails()
            ->with('user:id,name')
            ->get(['id', 'user_id', 'action', 'old_values', 'new_values', 'metadata', 'created_at', 'auditable_type', 'auditable_id'])
            ->sortByDesc(fn ($e) => [$e->created_at->getTimestamp(), $e->id])
            ->values();

        return response()->json([
            'creator' => $creditNote->creator,
            'created_at' => $creditNote->created_at,
            'updated_at' => $creditNote->updated_at,
            'events' => $events,
        ]);
    }
}
