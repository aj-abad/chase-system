<?php

namespace App\Http\Controllers;

use App\Events\EntityChanged;
use App\Http\Controllers\Concerns\ResolvesConcurrentUpdate;
use App\Models\Cheque;
use App\Models\DocStatus;
use App\Models\SalesInvoice;
use App\Services\ChequeBounceService;
use App\Services\ChequeClearService;
use App\Services\ChequePdfService;
use Carbon\CarbonImmutable;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\DB;

class ChequeController extends Controller
{
    use ResolvesConcurrentUpdate;

    public function index(Request $request): JsonResponse
    {
        $query = Cheque::with('customer:id,name,code');

        if ($search = $request->input('search')) {
            $query->where(function ($q) use ($search) {
                $q->where('cheques.id', 'ilike', "%{$search}%")
                    ->orWhere('cheque_no', 'ilike', "%{$search}%")
                    ->orWhere('bank', 'ilike', "%{$search}%")
                    ->orWhereHas('customer', fn ($cq) => $cq->where('name', 'ilike', "%{$search}%")
                        ->orWhere('code', 'ilike', "%{$search}%"));
            });
        }

        if ($request->filled('doc_status_id')) {
            $query->whereIn('doc_status_id', explode(',', $request->input('doc_status_id')));
        }
        if ($request->filled('customer_id')) {
            $query->whereIn('customer_id', explode(',', $request->input('customer_id')));
        }
        if ($request->filled('status')) {
            $query->whereIn('status', explode(',', $request->input('status')));
        }
        if ($request->filled('cheque_type')) {
            $query->whereIn('cheque_type', explode(',', $request->input('cheque_type')));
        }
        if ($request->filled('date_from')) {
            $query->where('received_date', '>=', $request->input('date_from'));
        }
        if ($request->filled('date_to')) {
            $query->where('received_date', '<=', $request->input('date_to'));
        }
        // PDC maturity range (drives the maturity view in P4).
        if ($request->filled('maturity_from')) {
            $query->where('maturity_date', '>=', $request->input('maturity_from'));
        }
        if ($request->filled('maturity_to')) {
            $query->where('maturity_date', '<=', $request->input('maturity_to'));
        }

        $perPage = $request->input('per_page', 100);

        $sortBy = $request->input('sort_by', 'id');
        $sortDirection = $request->input('sort_direction', 'desc');
        $sortDirection = in_array($sortDirection, ['asc', 'desc']) ? $sortDirection : 'desc';

        $sortableColumns = ['id', 'received_date', 'cheque_date', 'maturity_date', 'amount', 'doc_status'];

        if ($sortBy === 'doc_status') {
            $query->orderByDocStatusWorkflow($sortDirection);
        } elseif (in_array($sortBy, $sortableColumns)) {
            $query->orderByNullsLast($sortBy, $sortDirection);
        } else {
            $query->orderByNullsLast('id', $sortDirection);
        }

        return response()->json($query->paginate($perPage));
    }

    public function show(int $id): JsonResponse
    {
        $cheque = Cheque::with([
            'customer:id,name,code',
            'applications',
        ])->findOrFail($id);

        return response()->json($cheque);
    }

    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate($this->headerRules());
        $apps = $this->validateApplications($request);

        $cheque = $this->createCheque($validated, $apps, $request);

        return response()->json($this->loaded($cheque), 201);
    }

    public function update(Request $request, int $id): JsonResponse
    {
        $cheque = Cheque::findOrFail($id);

        if ($cheque->doc_status_name !== 'OPEN') {
            return response()->json(['message' => 'Only OPEN cheques can be edited.'], 422);
        }

        // Header-field merge guard. `applications` are replaced wholesale (not
        // field-mergeable), so pass no line relations — the trait only inspects
        // header fields here, which is the conflict surface that matters.
        if ($conflict = $this->detectUpdateConflicts($request, $cheque, array_keys($this->headerRules(true)), [])) {
            return $conflict;
        }

        $validated = $request->validate($this->headerRules(true));
        $apps = $request->has('applications') ? $this->validateApplications($request) : null;

        DB::transaction(function () use ($cheque, $validated, $apps, $request) {
            $validated['updated_by'] = $request->user()?->id;
            $validated['cheque_type'] = $this->deriveType(array_merge($cheque->only(['cheque_date', 'received_date', 'maturity_date']), $validated));

            $cheque->update($validated);

            if ($apps !== null) {
                $cheque->applications()->delete();
                $this->syncApplications($cheque, $apps);
            }
        });

        EntityChanged::dispatch('cheques', $cheque->id, 'updated');

        return response()->json($this->loaded($cheque->fresh()));
    }

    public function destroy(int $id): JsonResponse
    {
        $cheque = Cheque::findOrFail($id);

        if ($cheque->doc_status_name !== 'OPEN') {
            return response()->json(['message' => 'Only OPEN cheques can be deleted.'], 422);
        }

        $cheque->delete();

        return response()->json(null, 204);
    }

    public function post(int $id, Request $request): JsonResponse
    {
        $cheque = Cheque::findOrFail($id);

        if ($cheque->doc_status_name !== 'OPEN') {
            return response()->json(['message' => 'Only OPEN cheques can be posted.'], 422);
        }

        $fromStatus = $cheque->doc_status_name;

        // P1: posting commits the cheque to the register and puts it on-hand.
        // The AR-reducing effect happens later on clear (P2), not here.
        DB::transaction(function () use ($cheque, $request, $fromStatus) {
            $cheque->update([
                'doc_status_id' => DocStatus::idFor('POSTED'),
                'status' => 'ON_HAND',
                'posted_at' => now(),
                'posted_by_id' => $request->user()?->id,
                'updated_by' => $request->user()?->id,
            ]);

            $cheque->logAuditAction(
                'posted',
                ['doc_status' => $fromStatus],
                ['doc_status' => 'POSTED'],
            );
        });

        EntityChanged::dispatch('cheques', $cheque->id, 'updated');

        return response()->json($this->loaded($cheque->fresh()));
    }

    public function unpost(int $id, Request $request): JsonResponse
    {
        $request->validate([
            'unposted_reason' => ['required', 'string', 'max:30'],
        ]);

        $cheque = Cheque::findOrFail($id);

        if ($cheque->doc_status_name !== 'POSTED') {
            return response()->json(['message' => 'Only POSTED cheques can be unposted.'], 422);
        }

        // A cheque already moved past on-hand (deposited/cleared) carries AR or
        // bank side-effects that must be reversed through their own actions first.
        if ($cheque->status !== null && $cheque->status !== 'ON_HAND') {
            return response()->json(['message' => "Cannot unpost a {$cheque->status} cheque. Reverse the deposit/clear first."], 422);
        }

        $fromStatus = $cheque->doc_status_name;

        DB::transaction(function () use ($cheque, $request, $fromStatus) {
            $cheque->update([
                'doc_status_id' => DocStatus::idFor('OPEN'),
                'status' => null,
                'posted_at' => null,
                'posted_by_id' => null,
                'updated_by' => $request->user()?->id,
            ]);

            $cheque->logAuditAction(
                'unposted',
                ['doc_status' => $fromStatus],
                ['doc_status' => 'OPEN'],
                ['reason' => $request->input('unposted_reason')],
            );
        });

        EntityChanged::dispatch('cheques', $cheque->id, 'updated');

        return response()->json($this->loaded($cheque->fresh()));
    }

    public function cancel(int $id, Request $request): JsonResponse
    {
        $request->validate([
            'cancelled_reason' => ['required', 'string', 'max:30'],
        ]);

        $cheque = Cheque::findOrFail($id);

        if ($cheque->doc_status_name !== 'OPEN') {
            return response()->json(['message' => 'Only OPEN cheques can be cancelled. Unpost first if POSTED.'], 422);
        }

        $fromStatus = $cheque->doc_status_name;

        $cheque->update([
            'doc_status_id' => DocStatus::idFor('CANCELLED'),
            'cancelled_reason' => $request->input('cancelled_reason'),
            'updated_by' => $request->user()?->id,
        ]);

        $cheque->logAuditAction(
            'cancelled',
            ['doc_status' => $fromStatus],
            ['doc_status' => 'CANCELLED'],
            ['reason' => $request->input('cancelled_reason')],
        );

        EntityChanged::dispatch('cheques', $cheque->id, 'updated');

        return response()->json($this->loaded($cheque->fresh()));
    }

    /**
     * ON_HAND -> DEPOSITED. Records the depository account; no AR effect yet.
     * A postdated cheque can only be deposited once matured.
     */
    public function deposit(int $id, Request $request): JsonResponse
    {
        $validated = $request->validate([
            'depository_account' => ['required', 'string', 'max:50'],
            'deposited_date' => ['nullable', 'date'],
        ]);

        $cheque = Cheque::findOrFail($id);

        if ($cheque->doc_status_name !== 'POSTED' || $cheque->status !== 'ON_HAND') {
            return response()->json(['message' => 'Only a posted, on-hand cheque can be deposited.'], 422);
        }
        if ($cheque->cheque_type === 'POSTDATED' && ! $cheque->isMatured()) {
            return response()->json(['message' => 'Postdated cheque has not matured yet — cannot deposit before its maturity date.'], 422);
        }

        DB::transaction(function () use ($cheque, $validated, $request) {
            $cheque->update([
                'status' => 'DEPOSITED',
                'depository_account' => $validated['depository_account'],
                'deposited_date' => $validated['deposited_date'] ?? now()->toDateString(),
                'updated_by' => $request->user()?->id,
            ]);

            $cheque->logAuditAction('deposited', ['status' => 'ON_HAND'], ['status' => 'DEPOSITED'],
                ['depository_account' => $validated['depository_account']]);
        });

        EntityChanged::dispatch('cheques', $cheque->id, 'updated');

        return response()->json($this->loaded($cheque->fresh()));
    }

    /**
     * (ON_HAND | DEPOSITED) -> CLEARED. The AR-reducing event — applies the
     * cheque to its invoices via ChequeClearService (guards live in the service).
     */
    public function clear(int $id, Request $request): JsonResponse
    {
        $validated = $request->validate([
            'cleared_date' => ['nullable', 'date'],
        ]);

        $cheque = Cheque::findOrFail($id);

        if ($cheque->doc_status_name !== 'POSTED') {
            return response()->json(['message' => 'Only a posted cheque can be cleared.'], 422);
        }

        try {
            ChequeClearService::clear($cheque, $validated['cleared_date'] ?? null, $request->user()?->id);
        } catch (\RuntimeException $e) {
            return response()->json(['message' => $e->getMessage()], 422);
        }

        EntityChanged::dispatch('cheques', $cheque->id, 'updated');

        return response()->json($this->loaded($cheque->fresh()));
    }

    /**
     * (ON_HAND | DEPOSITED | CLEARED) -> BOUNCED. Reverses the AR effect when
     * this cheque had applied one (ChequeBounceService).
     */
    public function bounce(int $id, Request $request): JsonResponse
    {
        $validated = $request->validate([
            'bounce_reason' => ['required', 'string', 'max:50'],
            'bounced_date' => ['nullable', 'date'],
        ]);

        $cheque = Cheque::findOrFail($id);

        if ($cheque->doc_status_name !== 'POSTED') {
            return response()->json(['message' => 'Only a posted cheque can be bounced.'], 422);
        }

        try {
            ChequeBounceService::bounce($cheque, $validated['bounce_reason'], $validated['bounced_date'] ?? null, $request->user()?->id);
        } catch (\RuntimeException $e) {
            return response()->json(['message' => $e->getMessage()], 422);
        }

        EntityChanged::dispatch('cheques', $cheque->id, 'updated');

        return response()->json($this->loaded($cheque->fresh()));
    }

    /**
     * Record the replacement cheque for a bounced one: create a fresh OPEN
     * cheque from the payload and link it both ways (replacement_cheque_id).
     */
    public function replace(int $id, Request $request): JsonResponse
    {
        $bounced = Cheque::findOrFail($id);

        if ($bounced->status !== 'BOUNCED') {
            return response()->json(['message' => 'Only a bounced cheque can be replaced.'], 422);
        }
        if ($bounced->replacement_cheque_id) {
            return response()->json(['message' => 'This cheque has already been replaced.'], 422);
        }

        $validated = $request->validate($this->headerRules());
        $apps = $this->validateApplications($request);

        $replacement = DB::transaction(function () use ($validated, $apps, $request, $bounced) {
            $replacement = $this->createCheque($validated, $apps, $request);

            $bounced->update(['replacement_cheque_id' => $replacement->id, 'updated_by' => $request->user()?->id]);
            $bounced->logAuditAction('replaced',
                ['replacement_cheque_id' => null],
                ['replacement_cheque_id' => $replacement->id],
                ['replacement_cheque_no' => $replacement->cheque_no]);

            return $replacement;
        });

        EntityChanged::dispatch('cheques', $bounced->id, 'updated');

        return response()->json($this->loaded($replacement), 201);
    }

    /**
     * Maturity dashboard — uncleared postdated cheques bucketed by maturity
     * date (computed gate, Decision 3). Drives cash-flow visibility + the
     * legacy TREPT010 register gap.
     */
    public function maturity(Request $request): JsonResponse
    {
        $today = CarbonImmutable::now()->startOfDay();
        $weekEnd = $today->endOfWeek();
        $monthEnd = $today->endOfMonth();

        $query = Cheque::query()->pendingPdc()->with('customer:id,name,code');
        if ($request->filled('customer_id')) {
            $query->whereIn('customer_id', explode(',', $request->input('customer_id')));
        }

        $cheques = $query->orderBy('maturity_date')->get();

        $bucketOf = function ($c) use ($today, $weekEnd, $monthEnd): string {
            $m = $c->maturity_date;
            if ($m === null) {
                return 'matured';
            }
            if ($m->lt($today)) {
                return 'overdue';
            }
            if ($m->lte($weekEnd)) {
                return 'this_week';
            }
            if ($m->lte($monthEnd)) {
                return 'this_month';
            }

            return 'later';
        };

        $buckets = ['overdue' => [], 'matured' => [], 'this_week' => [], 'this_month' => [], 'later' => []];
        foreach ($cheques as $c) {
            // A maturity date in the past that is still pending is overdue; one
            // landing exactly today counts as matured (clearing-eligible now).
            $bucket = $bucketOf($c);
            if ($bucket === 'overdue' && $c->isMatured() && $c->maturity_date?->eq($today)) {
                $bucket = 'matured';
            }
            $buckets[$bucket][] = $c;
        }

        $summary = collect($buckets)->map(fn ($rows) => [
            'count' => count($rows),
            'amount' => collect($rows)->sum(fn ($c) => (float) $c->amount),
        ]);

        return response()->json([
            'as_of' => $today->toDateString(),
            'summary' => $summary,
            'buckets' => $buckets,
            'total' => [
                'count' => $cheques->count(),
                'amount' => $cheques->sum(fn ($c) => (float) $c->amount),
            ],
        ]);
    }

    /**
     * Per-customer PDC ledger (computed, Decision 4) — the customer's cheques in
     * date order with a running balance: a received cheque debits the PDC
     * exposure, a cleared/bounced one credits it back. Reproduces the legacy
     * pdc_ledger artifact without a stored table.
     */
    public function pdcLedger(Request $request): JsonResponse
    {
        $request->validate(['customer_id' => ['required', 'integer', 'exists:customers,id']]);
        $customerId = (int) $request->input('customer_id');

        $cheques = Cheque::where('customer_id', $customerId)
            ->whereNotNull('status')
            ->orderBy('received_date')
            ->orderBy('id')
            ->get();

        $balance = 0.0;
        $rows = [];
        foreach ($cheques as $c) {
            $amount = (float) $c->amount;
            $balance += $amount;
            $rows[] = [
                'cheque_id' => $c->id,
                'date' => $c->received_date?->toDateString(),
                'maturity_date' => $c->maturity_date?->toDateString(),
                'cheque_no' => $c->cheque_no,
                'particulars' => 'Cheque received'.($c->cheque_no ? " #{$c->cheque_no}" : ''),
                'debit' => $amount,
                'credit' => 0,
                'balance' => round($balance, 2),
                'status' => $c->status,
            ];
            if (in_array($c->status, ['CLEARED', 'BOUNCED'], true)) {
                $balance -= $amount;
                $rows[] = [
                    'cheque_id' => $c->id,
                    'date' => ($c->status === 'CLEARED' ? $c->cleared_date : $c->bounced_date)?->toDateString(),
                    'maturity_date' => $c->maturity_date?->toDateString(),
                    'cheque_no' => $c->cheque_no,
                    'particulars' => $c->status === 'CLEARED' ? 'Cheque cleared' : 'Cheque bounced',
                    'debit' => 0,
                    'credit' => $amount,
                    'balance' => round($balance, 2),
                    'status' => $c->status,
                ];
            }
        }

        return response()->json([
            'customer_id' => $customerId,
            'pdc_balance' => Cheque::where('customer_id', $customerId)->pendingPdc()->sum('amount'),
            'rows' => $rows,
        ]);
    }

    /**
     * Single-cheque register document (PDF). Posted cheques only (dev exempt).
     */
    public function print(int $id, Request $request): Response|JsonResponse
    {
        $cheque = Cheque::findOrFail($id);
        $isDev = app()->environment('local', 'development');

        if ($cheque->doc_status_name !== 'POSTED' && ! $isDev) {
            return response()->json(['message' => 'Only POSTED cheques can be printed.'], 422);
        }

        $cheque->logAuditAction($cheque->lastAuditedAt('printed') ? 'reprinted' : 'printed');

        return self::pdfResponse(
            ChequePdfService::generate($cheque->load(['customer', 'applications'])),
            $cheque->cheque_no ?? $cheque->id,
        );
    }

    private static function pdfResponse(string $content, int|string $id): Response
    {
        return response($content, 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => "inline; filename=\"CHQ-{$id}.pdf\"",
        ]);
    }

    /**
     * Audit history — creator + timestamps + event trail (cheque header plus
     * its application lines, matched by auditable_id).
     */
    public function auditTrails(int $id): JsonResponse
    {
        $cheque = Cheque::findOrFail($id);
        $cheque->load('creator:id,name,code');

        $columns = ['id', 'user_id', 'action', 'old_values', 'new_values', 'metadata', 'created_at', 'auditable_type', 'auditable_id'];

        $events = $cheque->auditTrails()
            ->with('user:id,name')
            ->get($columns)
            ->sortByDesc(fn ($e) => [$e->created_at->getTimestamp(), $e->id])
            ->values();

        return response()->json([
            'creator' => $cheque->creator,
            'created_at' => $cheque->created_at,
            'updated_at' => $cheque->updated_at,
            'events' => $events,
        ]);
    }

    // --- helpers -----------------------------------------------------------

    private function loaded(Cheque $cheque): Cheque
    {
        return $cheque->load(['customer:id,name,code', 'applications']);
    }

    /**
     * Create an OPEN cheque + its application lines (shared by store + replace).
     */
    private function createCheque(array $validated, array $apps, Request $request): Cheque
    {
        return DB::transaction(function () use ($validated, $apps, $request) {
            $validated['doc_status_id'] = DocStatus::idFor('OPEN');
            $validated['created_by'] = $request->user()?->id;
            $validated['cheque_type'] = $this->deriveType($validated);

            $cheque = Cheque::create($validated);
            $this->syncApplications($cheque, $apps);

            return $cheque;
        });
    }

    /**
     * Header validation. New/manual cheques (no `ar_payment_item_id`) get strict
     * rules; migrated history lands via ETL, not this endpoint. On update the
     * required fields relax to `sometimes`.
     */
    private function headerRules(bool $isUpdate = false): array
    {
        $req = $isUpdate ? 'sometimes' : 'required';

        return [
            'cheque_no' => [$req, 'string', 'max:25'],
            'customer_id' => ['nullable', 'integer', 'exists:customers,id'],
            'bank' => [$req, 'string', 'max:50'],
            'cheque_date' => [$req, 'date'],
            'maturity_date' => ['nullable', 'date'],
            'received_date' => [$req, 'date'],
            'amount' => [$req, 'numeric', 'min:0.01'],
            'remarks' => ['nullable', 'string', 'max:100'],
        ];
    }

    /**
     * Validate the nested application lines and resolve each SI number to a FK.
     * At least one line is required when applications are sent.
     */
    private function validateApplications(Request $request): array
    {
        $request->validate([
            'applications' => ['required', 'array', 'min:1'],
            'applications.*.si_number' => ['required', 'string', 'max:20'],
            'applications.*.amount' => ['required', 'numeric', 'min:0.01'],
        ]);

        return collect($request->input('applications'))->map(function ($line) {
            $siNumber = trim((string) $line['si_number']);
            $salesInvoiceId = SalesInvoice::where('si_number', $siNumber)
                ->orWhere('id', $siNumber)
                ->value('id');

            return [
                'si_number' => $siNumber,
                'sales_invoice_id' => $salesInvoiceId,
                'amount' => $line['amount'],
            ];
        })->all();
    }

    private function syncApplications(Cheque $cheque, array $apps): void
    {
        $cheque->applications()->createMany($apps);
        $cheque->update(['applied_amount' => collect($apps)->sum('amount')]);
    }

    /** POSTDATED when a maturity date sits after the cheque/received date. */
    private function deriveType(array $data): string
    {
        $maturity = $data['maturity_date'] ?? null;
        $base = $data['cheque_date'] ?? $data['received_date'] ?? null;

        if ($maturity && $base && $maturity > $base) {
            return 'POSTDATED';
        }

        return 'CURRENT';
    }
}
