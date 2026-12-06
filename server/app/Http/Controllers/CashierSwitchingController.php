<?php

namespace App\Http\Controllers;

use App\Events\EntityChanged;
use App\Http\Controllers\Concerns\ResolvesConcurrentUpdate;
use App\Models\CashierSwitching;
use App\Models\DocStatus;
use App\Services\CashierSwitchingPdfService;
use App\Services\CashierSwitchingService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\DB;

class CashierSwitchingController extends Controller
{
    use ResolvesConcurrentUpdate;

    public function index(Request $request): JsonResponse
    {
        $query = CashierSwitching::with('customer:id,name,code');

        if ($search = $request->input('search')) {
            $query->where(function ($q) use ($search) {
                $q->where('cashier_switchings.id', 'ilike', "%{$search}%")
                    ->orWhereHas('customer', fn ($cq) => $cq->where('name', 'ilike', "%{$search}%")
                        ->orWhere('code', 'ilike', "%{$search}%"))
                    ->orWhere('withdrawn_check_no', 'ilike', "%{$search}%")
                    ->orWhere('replacement_check_no', 'ilike', "%{$search}%")
                    ->orWhere('replacement_bank', 'ilike', "%{$search}%");
            });
        }

        if ($request->filled('doc_status_id')) {
            $query->whereIn('doc_status_id', explode(',', $request->input('doc_status_id')));
        }
        if ($request->filled('customer_id')) {
            $query->whereIn('customer_id', explode(',', $request->input('customer_id')));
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

        $sortableColumns = ['id', 'doc_date', 'withdrawn_amount', 'doc_status'];

        if ($sortBy === 'doc_status') {
            $query->orderByDocStatusWorkflow($sortDirection);
        } elseif (in_array($sortBy, $sortableColumns)) {
            $query->orderByNullsLast($sortBy, $sortDirection);
        } else {
            $query->orderByNullsLast('id', $sortDirection);
        }

        return response()->json($query->paginate($perPage));
    }

    /**
     * [Open RS] — the cheques a customer still has sitting on posted,
     * unbanked remittance slips. This is the lookup legacy offered instead of
     * making the cashier remember which slip a cheque went out on.
     */
    public function openRemittances(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'customer_id' => ['nullable', 'integer', 'exists:customers,id'],
            'search' => ['nullable', 'string', 'max:30'],
        ]);

        return response()->json([
            'data' => CashierSwitchingService::openRemittanceSlips(
                $validated['customer_id'] ?? null,
                $validated['search'] ?? null,
            ),
        ]);
    }

    /**
     * Validate a withdrawn cheque before the entry is saved, so the cashier
     * finds out at the field rather than at Save. The same check runs again in
     * store()/update() — this endpoint is the convenience, not the guard.
     */
    public function validateCheque(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'customer_id' => ['nullable', 'integer', 'exists:customers,id'],
            'check_no' => ['required', 'string', 'max:20'],
            'exclude_id' => ['nullable', 'integer'],
        ]);

        $error = CashierSwitchingService::validateWithdrawal(
            $validated['customer_id'] ?? null,
            $validated['check_no'],
            $validated['exclude_id'] ?? null,
        );

        return response()->json([
            'valid' => $error === null,
            'message' => $error,
            'cheque' => $error === null
                ? CashierSwitchingService::findOnSlip($validated['customer_id'] ?? null, $validated['check_no'])
                : null,
        ]);
    }

    public function show(int $id): JsonResponse
    {
        return response()->json(CashierSwitching::with('customer:id,name,code')->findOrFail($id));
    }

    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate($this->headerRules());

        if ($error = $this->withdrawalError($validated)) {
            return response()->json(['message' => $error], 422);
        }

        $validated['doc_status_id'] = DocStatus::idFor('OPEN');
        $validated['created_by'] = $request->user()?->id;

        $switching = CashierSwitching::create($validated);

        return response()->json($switching->fresh(), 201);
    }

    public function update(Request $request, int $id): JsonResponse
    {
        $switching = CashierSwitching::findOrFail($id);

        if ($switching->doc_status_name !== 'OPEN') {
            return response()->json(['message' => 'Only OPEN cashier switchings can be edited.'], 422);
        }

        if ($conflict = $this->detectUpdateConflicts($request, $switching, array_keys($this->headerRules(true)))) {
            return $conflict;
        }

        $validated = $request->validate($this->headerRules(true));

        // Guard the merged state: a payload that only moves the customer must
        // still be checked against the cheque already on the record.
        $merged = array_merge(
            $switching->only(['customer_id', 'withdrawn_type', 'withdrawn_check_no']),
            $validated,
        );
        if ($error = $this->withdrawalError($merged, $switching->id)) {
            return response()->json(['message' => $error], 422);
        }

        $validated['updated_by'] = $request->user()?->id;

        $switching->update($validated);

        return response()->json($switching->fresh());
    }

    public function destroy(int $id): JsonResponse
    {
        $switching = CashierSwitching::findOrFail($id);

        if ($switching->doc_status_name !== 'OPEN') {
            return response()->json(['message' => 'Only OPEN cashier switchings can be deleted.'], 422);
        }

        $switching->delete();

        return response()->json(null, 204);
    }

    public function post(int $id, Request $request): JsonResponse
    {
        $switching = CashierSwitching::findOrFail($id);

        if ($switching->doc_status_name !== 'OPEN') {
            return response()->json(['message' => 'Only OPEN cashier switchings can be posted.'], 422);
        }

        $fromStatus = $switching->doc_status_name;

        // Posting a check-switch finalizes the cash-management record; unlike
        // sales/inventory documents it has no ledger or stock side effects, so
        // this is a pure audited status transition (mirrors CashierDeposit).
        DB::transaction(function () use ($switching, $request, $fromStatus) {
            $switching->update([
                'doc_status_id' => DocStatus::idFor('POSTED'),
                'posted_at' => now(),
                'posted_by_id' => $request->user()?->id,
                'updated_by' => $request->user()?->id,
            ]);

            $switching->logAuditAction(
                'posted',
                ['doc_status' => $fromStatus],
                ['doc_status' => 'POSTED'],
            );
        });

        EntityChanged::dispatch('cashier-switchings', $switching->id, 'updated');

        return response()->json($switching->fresh());
    }

    public function unpost(int $id, Request $request): JsonResponse
    {
        $request->validate([
            'unposted_reason' => ['required', 'string', 'max:30'],
        ]);

        $switching = CashierSwitching::findOrFail($id);

        if ($switching->doc_status_name !== 'POSTED') {
            return response()->json(['message' => 'Only POSTED cashier switchings can be unposted.'], 422);
        }

        // No downstream guard: nothing references a cashier switching as a
        // child document (deposit_doc_no is a lateral legacy pointer, not a
        // dependent record), so reverting to OPEN is always safe.
        $fromStatus = $switching->doc_status_name;

        DB::transaction(function () use ($switching, $request, $fromStatus) {
            $switching->update([
                'doc_status_id' => DocStatus::idFor('OPEN'),
                'posted_at' => null,
                'posted_by_id' => null,
                'updated_by' => $request->user()?->id,
            ]);

            $switching->logAuditAction(
                'unposted',
                ['doc_status' => $fromStatus],
                ['doc_status' => 'OPEN'],
                ['reason' => $request->input('unposted_reason')],
            );
        });

        EntityChanged::dispatch('cashier-switchings', $switching->id, 'updated');

        return response()->json($switching->fresh());
    }

    public function cancel(int $id, Request $request): JsonResponse
    {
        $request->validate([
            'cancelled_reason' => ['required', 'string', 'max:30'],
        ]);

        $switching = CashierSwitching::findOrFail($id);

        if ($switching->doc_status_name !== 'OPEN') {
            return response()->json(['message' => 'Only OPEN cashier switchings can be cancelled. Unpost first if POSTED.'], 422);
        }

        $fromStatus = $switching->doc_status_name;

        $switching->update([
            'doc_status_id' => DocStatus::idFor('CANCELLED'),
            'cancelled_reason' => $request->input('cancelled_reason'),
            'updated_by' => $request->user()?->id,
        ]);

        $switching->logAuditAction(
            'cancelled',
            ['doc_status' => $fromStatus],
            ['doc_status' => 'CANCELLED'],
            ['reason' => $request->input('cancelled_reason')],
        );

        EntityChanged::dispatch('cashier-switchings', $switching->id, 'updated');

        return response()->json($switching->fresh());
    }

    /**
     * The Cashier Switching Slip (legacy ReportsSW / TPRX035) — the paper the
     * customer signs when the instrument changes hands. Posted only, dev
     * excepted: an unposted switch is still a draft of a physical exchange.
     */
    public function print(int $id, Request $request): Response|JsonResponse
    {
        $switching = CashierSwitching::with('customer:id,name,code')->findOrFail($id);
        $isDev = app()->environment('local', 'development');

        if ($switching->doc_status_name !== 'POSTED' && ! $isDev) {
            return response()->json(['message' => 'Print not allowed — document not posted.'], 422);
        }

        $isReprint = (bool) $switching->lastAuditedAt('printed');
        $switching->logAuditAction($isReprint ? 'reprinted' : 'printed');
        $switching->forceFill([
            'printed_by_id' => $request->user()?->id,
            'printed_at' => now(),
        ])->saveQuietly();

        return response(CashierSwitchingPdfService::generate($switching, $isReprint), 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => "inline; filename=\"SW-{$switching->id}.pdf\"",
        ]);
    }

    /**
     * Legacy's withdrawal guards, applied to a header payload. Only a CHECK
     * withdrawal is checked — a cash withdrawal has no instrument to trace.
     *
     * @param  array<string, mixed>  $data
     */
    private function withdrawalError(array $data, ?int $excludeId = null): ?string
    {
        if (($data['withdrawn_type'] ?? null) !== 'CHECK') {
            return null;
        }

        return CashierSwitchingService::validateWithdrawal(
            $data['customer_id'] ?? null,
            $data['withdrawn_check_no'] ?? null,
            $excludeId,
        );
    }

    /**
     * Audit history — creator + timestamps + event trail. Separated from show()
     * so the detail payload stays lean. Header-only document, so there is no
     * line-item morph to merge in (unlike order-slips / pickup-authorities).
     */
    public function auditTrails(int $id): JsonResponse
    {
        $switching = CashierSwitching::findOrFail($id);
        $switching->load('creator:id,name,code');

        $columns = ['id', 'user_id', 'action', 'old_values', 'new_values', 'metadata', 'created_at', 'auditable_type', 'auditable_id'];

        $events = $switching->auditTrails()
            ->with('user:id,name')
            ->get($columns)
            ->sortByDesc(fn ($e) => [$e->created_at->getTimestamp(), $e->id])
            ->values();

        return response()->json([
            'creator' => $switching->creator,
            'created_at' => $switching->created_at,
            'updated_at' => $switching->updated_at,
            'events' => $events,
        ]);
    }

    /**
     * Header validation shared by store() and update(). On update the required
     * fields relax to `sometimes` so partial payloads are accepted.
     */
    private function headerRules(bool $isUpdate = false): array
    {
        return [
            'doc_date' => [$isUpdate ? 'sometimes' : 'required', 'date'],
            'customer_id' => ['nullable', 'integer', 'exists:customers,id'],
            'remarks' => ['nullable', 'string', 'max:100'],

            // Withdrawn instrument (the cheque being pulled back).
            'withdrawn_type' => ['nullable', 'string', 'in:CASH,CHECK'],
            'withdrawn_amount' => [$isUpdate ? 'sometimes' : 'required', 'numeric', 'min:0'],
            'withdrawn_check_no' => ['nullable', 'string', 'max:20'],
            'withdrawn_check_date' => ['nullable', 'date'],
            'withdrawn_bank' => ['nullable', 'string', 'max:50'],
            'withdrawn_check_class' => ['nullable', 'string', 'max:20'],

            // Replacement instrument (cash or the substitute cheque).
            'replacement_type' => ['nullable', 'string', 'in:CASH,CHECK'],
            'replacement_amount' => ['nullable', 'numeric', 'min:0'],
            'replacement_check_no' => ['nullable', 'string', 'max:20'],
            'replacement_check_date' => ['nullable', 'date'],
            'replacement_bank' => ['nullable', 'string', 'max:50'],
            'replacement_check_class' => ['nullable', 'string', 'max:20'],
            'replacement_deposit_account' => ['nullable', 'string', 'max:20'],

            // Legacy deposit linkage (set when the replacement gets deposited).
            'deposit_doc_no' => ['nullable', 'integer'],
            'deposit_date' => ['nullable', 'date'],
        ];
    }
}
