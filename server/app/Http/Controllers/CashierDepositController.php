<?php

namespace App\Http\Controllers;

use App\Models\CashierDeposit;
use App\Models\Cheque;
use App\Models\DocStatus;
use App\Models\PaymentRemittance;
use App\Services\CashierDepositPdfService;
use App\Services\CashierDepositService;
use App\Services\CashierDepositUnpostService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\DB;

class CashierDepositController extends Controller
{
    /** Single source of truth for detail-payload eager loads. */
    private const DETAIL_RELATIONS = ['remittances', 'cheques.customer:id,name,code'];

    public function index(Request $request): JsonResponse
    {
        $query = CashierDeposit::query();

        if ($search = $request->input('search')) {
            $query->where(function ($q) use ($search) {
                $q->where('id', 'ilike', "%{$search}%")
                    ->orWhere('deposit_account', 'ilike', "%{$search}%")
                    ->orWhere('deposit_reference', 'ilike', "%{$search}%");
            });
        }

        if ($request->filled('doc_status_id')) {
            $query->whereIn('doc_status_id', explode(',', $request->input('doc_status_id')));
        }
        if ($request->filled('deposit_account')) {
            $query->where('deposit_account', $request->input('deposit_account'));
        }
        if ($request->filled('deposit_type')) {
            $query->where('deposit_type', $request->input('deposit_type'));
        }
        if ($request->filled('date_from')) {
            $query->where('deposit_date', '>=', $request->input('date_from'));
        }
        if ($request->filled('date_to')) {
            $query->where('deposit_date', '<=', $request->input('date_to'));
        }

        $perPage = $request->input('per_page', 100);

        $sortBy = $request->input('sort_by', 'id');
        $sortDirection = $request->input('sort_direction', 'desc');
        $sortDirection = in_array($sortDirection, ['asc', 'desc']) ? $sortDirection : 'desc';

        $sortableColumns = ['id', 'deposit_date', 'deposit_account', 'deposit_type', 'amount', 'doc_status'];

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
     * What the cashier can still bank — legacy's Cash On Hand Selection and
     * Total Checks On Hand (GetOnHand, TPRX015/027). The filter parameters are
     * legacy's "Process Filter"; the selection itself stays on the client until
     * the deposit is saved, exactly as the legacy browse did.
     */
    public function onHand(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'deposit_type' => ['nullable', 'string', 'in:Cash,Cheque'],
            'date_from' => ['nullable', 'date'],
            'date_to' => ['nullable', 'date'],
            'salesman_id' => ['nullable'],
            'customer_id' => ['nullable'],
        ]);

        $type = $validated['deposit_type'] ?? 'Cash';
        $rows = CashierDepositService::onHand($type, $validated);
        $amountColumn = $type === 'Cheque' ? 'amount' : 'cash';

        return response()->json([
            'deposit_type' => $type,
            'data' => $rows,
            'totals' => [
                'count' => $rows->count(),
                'amount' => round((float) $rows->sum(fn ($r) => (float) $r->{$amountColumn}), 2),
            ],
        ]);
    }

    public function show(int $id): JsonResponse
    {
        $deposit = CashierDeposit::with(self::DETAIL_RELATIONS)->findOrFail($id);

        return response()->json($deposit);
    }

    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate($this->headerRules());
        $chequeIds = $request->input('cheque_ids', []);
        $remittanceIds = $request->input('remittance_ids', []);

        if ($error = CashierDepositService::entryError($validated, $chequeIds, $remittanceIds)) {
            return response()->json(['message' => $error], 422);
        }

        $deposit = DB::transaction(function () use ($validated, $chequeIds, $remittanceIds, $request) {
            $deposit = CashierDeposit::create([
                ...$validated,
                'doc_status_id' => DocStatus::idFor('OPEN'),
                'created_by' => $request->user()?->id,
            ]);

            $this->syncSelection($deposit, $remittanceIds, $chequeIds);

            return $deposit;
        });

        return response()->json($deposit->load(self::DETAIL_RELATIONS), 201);
    }

    public function update(Request $request, int $id): JsonResponse
    {
        $deposit = CashierDeposit::findOrFail($id);

        if ($deposit->doc_status_name !== 'OPEN') {
            return response()->json(['message' => 'Only OPEN deposits can be edited.'], 422);
        }

        $validated = $request->validate($this->headerRules(true));

        // The guards read the merged state, not just what was sent: a payload
        // that only moves the amount must still agree with the stored tally.
        $merged = array_merge($deposit->only(array_keys($this->headerRules(true))), $validated);
        $chequeIds = $request->has('cheque_ids')
            ? $request->input('cheque_ids', [])
            : $deposit->cheques()->pluck('id')->all();
        $remittanceIds = $request->has('remittance_ids')
            ? $request->input('remittance_ids', [])
            : $deposit->remittances()->pluck('id')->all();

        if ($error = CashierDepositService::entryError($merged, $chequeIds, $remittanceIds)) {
            return response()->json(['message' => $error], 422);
        }

        DB::transaction(function () use ($deposit, $validated, $request, $remittanceIds, $chequeIds) {
            $deposit->update([...$validated, 'updated_by' => $request->user()?->id]);

            if ($request->has('remittance_ids') || $request->has('cheque_ids')) {
                $this->syncSelection($deposit, $remittanceIds, $chequeIds);
            }
        });

        return response()->json($deposit->fresh()->load(self::DETAIL_RELATIONS));
    }

    public function post(int $id, Request $request): JsonResponse
    {
        $deposit = CashierDeposit::findOrFail($id);

        if ($deposit->doc_status_name !== 'OPEN') {
            return response()->json(['message' => 'Only OPEN deposits can be posted.'], 422);
        }

        DB::transaction(function () use ($deposit, $request) {
            $deposit->update([
                'doc_status_id' => DocStatus::idFor('POSTED'),
                'posted_by_id' => $request->user()?->id,
                'posted_at' => now(),
                'updated_by' => $request->user()?->id,
            ]);

            // Banking the bundle is what moves its cheques ON_HAND -> DEPOSITED;
            // until then they are only earmarked. Mirrors the single-cheque
            // deposit action, which records the same three columns.
            foreach ($deposit->cheques()->where('status', 'ON_HAND')->get() as $cheque) {
                $cheque->update([
                    'status' => 'DEPOSITED',
                    'depository_account' => $deposit->deposit_account,
                    'deposited_date' => $deposit->deposit_date?->toDateString() ?? now()->toDateString(),
                    'updated_by' => $request->user()?->id,
                ]);
                $cheque->logAuditAction('deposited', ['status' => 'ON_HAND'], ['status' => 'DEPOSITED'],
                    ['cashier_deposit_id' => $deposit->id, 'depository_account' => $deposit->deposit_account]);
            }
        });

        return response()->json($deposit->fresh()->load(self::DETAIL_RELATIONS));
    }

    public function unpost(int $id, Request $request): JsonResponse
    {
        $request->validate([
            'unposted_reason' => ['nullable', 'string', 'max:100'],
        ]);

        $deposit = CashierDeposit::findOrFail($id);

        // A cleared or bounced cheque has moved past this deposit — reversing
        // the banking would contradict what the bank has already told us.
        $settled = $deposit->cheques()->whereIn('status', ['CLEARED', 'BOUNCED'])->count();
        if ($settled > 0) {
            return response()->json([
                'message' => "Cannot unpost: {$settled} cheque(s) on this deposit have already cleared or bounced.",
            ], 422);
        }

        try {
            $deposit = CashierDepositUnpostService::unpost($deposit, $request->input('unposted_reason'), $request->user()?->id);
        } catch (\RuntimeException $e) {
            return response()->json(['message' => $e->getMessage()], 422);
        }

        DB::transaction(function () use ($deposit, $request) {
            foreach ($deposit->cheques()->where('status', 'DEPOSITED')->get() as $cheque) {
                $cheque->update([
                    'status' => 'ON_HAND',
                    'deposited_date' => null,
                    'updated_by' => $request->user()?->id,
                ]);
                $cheque->logAuditAction('undeposited', ['status' => 'DEPOSITED'], ['status' => 'ON_HAND'],
                    ['cashier_deposit_id' => $deposit->id]);
            }
        });

        return response()->json($deposit->fresh()->load(self::DETAIL_RELATIONS));
    }

    public function destroy(int $id): JsonResponse
    {
        $deposit = CashierDeposit::findOrFail($id);

        if ($deposit->doc_status_name !== 'OPEN') {
            return response()->json(['message' => 'Only OPEN deposits can be deleted.'], 422);
        }

        DB::transaction(function () use ($deposit) {
            $this->syncSelection($deposit, [], []);
            $deposit->delete();
        });

        return response()->json(null, 204);
    }

    /**
     * The Deposit Slip (legacy ReportsDS / TPRX018) — the paper that goes to
     * the bank with the bundle. Legacy refused to print an unposted one
     * ("Print not allowed! Document not Posted!") because the slip is a
     * declaration, not a worksheet; that guard is kept, dev excepted.
     */
    public function print(int $id, Request $request): Response|JsonResponse
    {
        $deposit = CashierDeposit::with(self::DETAIL_RELATIONS)->findOrFail($id);
        $isDev = app()->environment('local', 'development');

        if ($deposit->doc_status_name !== 'POSTED' && ! $isDev) {
            return response()->json(['message' => 'Print not allowed — document not posted.'], 422);
        }

        $isReprint = (bool) $deposit->lastAuditedAt('printed');
        $deposit->logAuditAction($isReprint ? 'reprinted' : 'printed');
        $deposit->forceFill([
            'printed_by_id' => $request->user()?->id,
            'printed_at' => now(),
        ])->saveQuietly();

        return response(CashierDepositPdfService::generate($deposit, $isReprint), 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => "inline; filename=\"DS-{$deposit->id}.pdf\"",
        ]);
    }

    /**
     * Full-replace the deposit's remittance and cheque selection. Tagging is a
     * pair of lateral pointers (the legacy DEPOSITTAG / DEPOSITDOC columns), so
     * a change has to clear the old set before claiming the new one.
     *
     * @param  list<int>  $remittanceIds
     * @param  list<int>  $chequeIds
     */
    private function syncSelection(CashierDeposit $deposit, array $remittanceIds, array $chequeIds): void
    {
        PaymentRemittance::where('deposit_doc_no', $deposit->id)->update([
            'deposit_tag' => false,
            'deposit_doc_no' => null,
            'deposit_date' => null,
            'deposit_account' => null,
        ]);
        Cheque::where('cashier_deposit_id', $deposit->id)->update(['cashier_deposit_id' => null]);

        if ($remittanceIds !== []) {
            PaymentRemittance::whereIn('id', $remittanceIds)
                ->withStatus('POSTED')
                ->where('deposit_tag', false)
                ->update([
                    'deposit_tag' => true,
                    'deposit_doc_no' => $deposit->id,
                    'deposit_date' => $deposit->deposit_date,
                    'deposit_account' => $deposit->deposit_account,
                ]);
        }

        $selectable = CashierDepositService::selectableChequeIds($chequeIds, $deposit);
        if ($selectable !== []) {
            Cheque::whereIn('id', $selectable)->update(['cashier_deposit_id' => $deposit->id]);
        }
    }

    /** Header validation shared by store() and update(). */
    private function headerRules(bool $isUpdate = false): array
    {
        $required = $isUpdate ? 'sometimes' : 'required';

        return [
            'deposit_date' => [$required, 'date'],
            'deposit_account' => [$required, 'string', 'max:20'],
            'deposit_type' => [$required, 'string', 'in:Cash,Cheque'],
            'deposit_reference' => ['nullable', 'string', 'max:20'],
            'amount' => [$required, 'numeric', 'min:0'],
            'remarks' => ['nullable', 'string', 'max:100'],
            'denom_1000' => ['nullable', 'integer', 'min:0'],
            'denom_500' => ['nullable', 'integer', 'min:0'],
            'denom_200' => ['nullable', 'integer', 'min:0'],
            'denom_100' => ['nullable', 'integer', 'min:0'],
            'denom_50' => ['nullable', 'integer', 'min:0'],
            'denom_20' => ['nullable', 'integer', 'min:0'],
            'denom_10' => ['nullable', 'integer', 'min:0'],
            'denom_5' => ['nullable', 'integer', 'min:0'],
            'denom_1' => ['nullable', 'integer', 'min:0'],
            'denom_coins' => ['nullable', 'numeric', 'min:0'],
        ];
    }
}
