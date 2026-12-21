<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Concerns\ResolvesConcurrentUpdate;
use App\Models\DocStatus;
use App\Models\PaymentRemittance;
use App\Models\PaymentRemittanceItem;
use App\Services\RemittancePdfService;
use App\Services\RemittancePostService;
use App\Services\RemittanceUnpostService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\DB;

class RemittanceController extends Controller
{
    use ResolvesConcurrentUpdate;

    public function index(Request $request): JsonResponse
    {
        $query = PaymentRemittance::with(['salesman:id,name,code']);

        if ($search = $request->input('search')) {
            $query->where(function ($q) use ($search) {
                $q->where('payment_remittances.id', 'ilike', "%{$search}%")
                    ->orWhere('salesman_name', 'ilike', "%{$search}%")
                    ->orWhereHas('salesman', fn ($sq) => $sq->where('name', 'ilike', "%{$search}%"));
            });
        }

        if ($request->filled('rs_type')) {
            $query->whereIn('rs_type', explode(',', $request->input('rs_type')));
        }
        if ($request->filled('doc_status_id')) {
            $query->whereIn('doc_status_id', explode(',', $request->input('doc_status_id')));
        }
        if ($request->filled('salesman_id')) {
            $query->whereIn('salesman_id', explode(',', $request->input('salesman_id')));
        }
        if ($request->filled('deposit_tag')) {
            $query->where('deposit_tag', $request->boolean('deposit_tag'));
        }
        if ($request->filled('date_from')) {
            $query->where('pr_date', '>=', $request->input('date_from'));
        }
        if ($request->filled('date_to')) {
            $query->where('pr_date', '<=', $request->input('date_to'));
        }

        $perPage = $request->input('per_page', 100);

        $sortBy = $request->input('sort_by', 'id');
        $sortDirection = $request->input('sort_direction', 'desc');
        $sortDirection = in_array($sortDirection, ['asc', 'desc']) ? $sortDirection : 'desc';

        $sortableColumns = [
            'id', 'pr_date', 'rs_type',
            'cash', 'cheque', 'pr_amount', 'doc_status',
        ];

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
        $rs = PaymentRemittance::with(['salesman', 'items', 'cashDenominations'])
            ->findOrFail($id);

        return response()->json($rs);
    }

    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate($this->headerRules());

        $request->validate([
            'items' => ['nullable', 'array'],
            'items.*.payment_type' => ['required', 'string', 'max:10'],
            'items.*.bank' => ['nullable', 'string', 'max:50'],
            'items.*.account_no' => ['nullable', 'string', 'max:20'],
            'items.*.account_name' => ['nullable', 'string', 'max:50'],
            'items.*.check_no' => ['required', 'string', 'max:20'],
            'items.*.check_date' => ['nullable', 'date'],
            'items.*.amount' => ['required', 'numeric', 'min:0'],
            'items.*.customer_code' => ['nullable', 'string', 'max:15'],
            'items.*.company' => ['nullable', 'string', 'max:50'],
        ]);

        if ($mismatch = $this->denominationMismatch($validated)) {
            return $mismatch;
        }

        // Validate cheque items sum equals cheque
        $chequeItems = $request->input('items', []);
        $chequeSum = array_sum(array_column($chequeItems, 'amount'));
        $cheque = (float) ($validated['cheque'] ?? 0);
        if (count($chequeItems) > 0 && round($chequeSum, 2) !== round($cheque, 2)) {
            return response()->json([
                'message' => 'Cheque items total does not match cheque amount.',
                'errors' => ['cheque' => ["Cheque items sum ({$chequeSum}) does not equal cheque ({$cheque})."]],
            ], 422);
        }

        // Reject duplicate cheque numbers — within this slip, and against any
        // cheque already remitted on a non-cancelled remittance (a physical
        // cheque can only be remitted once). Legacy TPRX2 carried no such guard.
        if ($dupError = $this->duplicateChequeError($chequeItems)) {
            return response()->json($dupError, 422);
        }

        $validated['doc_status_id'] = DocStatus::idFor('OPEN');
        $validated['created_by'] = $request->user()?->id;
        $validated['pr_date'] = $validated['pr_date'] ?? now()->toDateString();

        $rs = DB::transaction(function () use ($validated, $chequeItems) {
            $rs = PaymentRemittance::create($validated);

            foreach ($chequeItems as $index => $lineInput) {
                $rs->items()->create([
                    'line_number' => $index + 1,
                    'pr_date' => $validated['pr_date'],
                    'payment_type' => $lineInput['payment_type'],
                    'payment_code' => 'CHEQUE',
                    'bank' => $lineInput['bank'] ?? null,
                    'account_no' => $lineInput['account_no'] ?? null,
                    'account_name' => $lineInput['account_name'] ?? null,
                    'check_no' => $lineInput['check_no'],
                    'check_date' => $lineInput['check_date'] ?? null,
                    'amount' => $lineInput['amount'],
                    'customer_code' => $lineInput['customer_code'] ?? null,
                    'company' => $lineInput['company'] ?? null,
                ]);
            }

            $this->syncDenominations($rs, $validated);

            return $rs;
        });

        return response()->json($rs->load(['salesman', 'items', 'cashDenominations']), 201);
    }

    public function update(Request $request, int $id): JsonResponse
    {
        $rs = PaymentRemittance::findOrFail($id);

        if ($rs->doc_status_name !== 'OPEN') {
            return response()->json(['message' => 'Only OPEN remittance slips can be edited.'], 422);
        }

        // Header-only update — cheque items are set at create time and are not
        // resent here, so guard the editable header fields only (no items key).
        if ($conflict = $this->detectUpdateConflicts($request, $rs, array_keys($this->headerRules(true)), [])) {
            return $conflict;
        }

        $validated = $request->validate($this->headerRules(true));

        // The counted cash IS the breakdown, so an edit re-checks the two
        // against each other and rewrites the stored denominations. Without
        // this, editing an OPEN slip could leave the header's cash disagreeing
        // with the cash_denominations row that store() wrote.
        if ($mismatch = $this->denominationMismatch($validated)) {
            return $mismatch;
        }

        $validated['updated_by'] = $request->user()?->id;

        DB::transaction(function () use ($rs, $validated) {
            $rs->update($validated);
            $this->syncDenominations($rs, $validated);
        });

        return response()->json($rs->fresh()->load(['salesman', 'items', 'cashDenominations']));
    }

    public function post(int $id, Request $request): JsonResponse
    {
        $rs = PaymentRemittance::findOrFail($id);

        try {
            $rs = RemittancePostService::post($rs, $request->user()?->id);
        } catch (\RuntimeException $e) {
            return response()->json(['message' => $e->getMessage()], 422);
        }

        return response()->json($rs->fresh()->load(['salesman', 'items', 'cashDenominations']));
    }

    public function cancel(int $id, Request $request): JsonResponse
    {
        $request->validate([
            'cancelled_reason' => ['required', 'string', 'max:30'],
        ]);

        $rs = PaymentRemittance::findOrFail($id);

        if ($rs->doc_status_name !== 'OPEN') {
            return response()->json(['message' => 'Only OPEN remittance slips can be cancelled.'], 422);
        }

        $rs->update([
            'doc_status_id' => DocStatus::idFor('CANCELLED'),
            'cancelled_reason' => $request->input('cancelled_reason'),
            'updated_by' => $request->user()?->id,
        ]);

        return response()->json($rs->fresh()->load(['salesman', 'items', 'cashDenominations']));
    }

    public function unpost(int $id, Request $request): JsonResponse
    {
        $request->validate([
            'unposted_reason' => ['nullable', 'string', 'max:100'],
        ]);

        $rs = PaymentRemittance::findOrFail($id);

        try {
            $rs = RemittanceUnpostService::unpost($rs, $request->input('unposted_reason'), $request->user()?->id);
        } catch (\RuntimeException $e) {
            return response()->json(['message' => $e->getMessage()], 422);
        }

        return response()->json($rs->fresh()->load(['salesman', 'items', 'cashDenominations']));
    }

    public function destroy(int $id): JsonResponse
    {
        $rs = PaymentRemittance::findOrFail($id);

        if ($rs->doc_status_name !== 'OPEN') {
            return response()->json(['message' => 'Only OPEN remittance slips can be deleted.'], 422);
        }

        $rs->delete();

        return response()->json(null, 204);
    }

    /**
     * Render the remittance-slip PDF. OPEN/POSTED slips print (reprints on
     * subsequent calls); dev prints any status.
     */
    public function print(int $id, Request $request): Response|JsonResponse
    {
        $rs = PaymentRemittance::findOrFail($id);
        $isDev = app()->environment('local', 'development');
        $status = $rs->doc_status_name;

        if (! in_array($status, ['OPEN', 'POSTED'], true) && ! $isDev) {
            return response()->json(['message' => 'Only OPEN or POSTED remittance slips can be printed.'], 422);
        }

        $rs->logAuditAction($rs->lastAuditedAt('printed') ? 'reprinted' : 'printed');
        $rs->forceFill([
            'printed_by_id' => $request->user()?->id,
            'printed_at' => now(),
        ])->saveQuietly();

        return self::pdfResponse(RemittancePdfService::generate($rs), $rs->id);
    }

    private static function pdfResponse(string $content, int|string $id): Response
    {
        return response($content, 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => "inline; filename=\"RS-{$id}.pdf\"",
        ]);
    }

    /**
     * Returns a 422 error payload when the submitted cheque items contain a
     * duplicate cheque number (within the slip) or reuse one already on an
     * active remittance; null when the cheque numbers are clean.
     */
    private function duplicateChequeError(array $chequeItems): ?array
    {
        $checkNos = array_filter(array_map(
            fn ($i) => trim((string) ($i['check_no'] ?? '')),
            $chequeItems,
        ));

        $seen = [];
        $dupInSlip = [];
        foreach ($checkNos as $no) {
            if (isset($seen[$no])) {
                $dupInSlip[$no] = $no;
            }
            $seen[$no] = true;
        }
        if (! empty($dupInSlip)) {
            return [
                'message' => 'Duplicate cheque number in this remittance: '.implode(', ', $dupInSlip),
                'errors' => ['items' => ['Each cheque number must be unique within the remittance.']],
            ];
        }

        if (! empty($checkNos)) {
            $clash = PaymentRemittanceItem::whereIn('check_no', array_values($checkNos))
                ->whereHas('paymentRemittance', fn ($q) => $q->whereNull('cancelled_reason'))
                ->pluck('check_no')
                ->map(fn ($n) => trim((string) $n))
                ->unique()
                ->values()
                ->all();
            if (! empty($clash)) {
                return [
                    'message' => 'Cheque number already remitted on another slip: '.implode(', ', $clash),
                    'errors' => ['items' => ['Cheque number already used on an active remittance.']],
                ];
            }
        }

        return null;
    }

    private function headerRules(bool $isUpdate = false): array
    {
        return [
            'pr_date' => [$isUpdate ? 'sometimes' : 'required', 'date'],
            'rs_type' => [$isUpdate ? 'sometimes' : 'required', 'string', 'in:INVOICE,OPEN,COLLECTION'],
            'ref_no' => [$isUpdate ? 'nullable' : 'required_if:rs_type,INVOICE', 'nullable', 'integer', 'exists:warehouse_manifests,id'],
            'arl_no' => [$isUpdate ? 'nullable' : 'required_if:rs_type,COLLECTION', 'nullable', 'integer', 'exists:ar_ledgers,id'],
            'salesman_id' => [$isUpdate ? 'sometimes' : 'required', 'integer', 'exists:salesmen,id'],
            'cash' => ['nullable', 'numeric', 'min:0'],
            'cheque' => ['nullable', 'numeric', 'min:0'],
            'pr_amount' => [$isUpdate ? 'sometimes' : 'required', 'numeric', 'min:0'],
            'ar_manager_code' => ['nullable', 'string', 'max:15'],
            'ar_manager_name' => ['nullable', 'string', 'max:30'],
            'transaction_type' => ['nullable', 'string', 'max:10'],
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
            'denom_cents' => ['nullable', 'integer', 'min:0'],
            'denom_coins' => ['nullable', 'numeric', 'min:0'],
        ];
    }

    /**
     * Refuse a slip whose counted cash does not equal its denomination
     * breakdown. The two are the same money: in 216,279 posted legacy
     * remittances every breakdown equals CASH, and there is not one row with
     * cash but no breakdown (or the reverse). The client derives the cash
     * amount from the breakdown, so this is the backstop.
     */
    private function denominationMismatch(array $validated): ?JsonResponse
    {
        $denomSum = $this->calculateDenominationSum($validated);
        $cash = (float) ($validated['cash'] ?? 0);

        if (round($denomSum, 2) === round($cash, 2)) {
            return null;
        }

        return response()->json([
            'message' => 'Denomination total does not match cash amount.',
            'errors' => ['cash' => ["Denomination sum ({$denomSum}) does not equal cash ({$cash})."]],
        ], 422);
    }

    /** Write the counted breakdown, one row per slip. */
    private function syncDenominations(PaymentRemittance $rs, array $validated): void
    {
        $rs->cashDenominations()->updateOrCreate([], [
            'quantity_1000' => $validated['denom_1000'] ?? 0,
            'amount_1000' => ($validated['denom_1000'] ?? 0) * 1000,
            'quantity_500' => $validated['denom_500'] ?? 0,
            'amount_500' => ($validated['denom_500'] ?? 0) * 500,
            'quantity_200' => $validated['denom_200'] ?? 0,
            'amount_200' => ($validated['denom_200'] ?? 0) * 200,
            'quantity_100' => $validated['denom_100'] ?? 0,
            'amount_100' => ($validated['denom_100'] ?? 0) * 100,
            'quantity_50' => $validated['denom_50'] ?? 0,
            'amount_50' => ($validated['denom_50'] ?? 0) * 50,
            'quantity_20' => $validated['denom_20'] ?? 0,
            'amount_20' => ($validated['denom_20'] ?? 0) * 20,
            'coins' => $validated['denom_coins'] ?? 0,
        ]);
    }

    private function calculateDenominationSum(array $data): float
    {
        return (float) (
            ($data['denom_1000'] ?? 0) * 1000 +
            ($data['denom_500'] ?? 0) * 500 +
            ($data['denom_200'] ?? 0) * 200 +
            ($data['denom_100'] ?? 0) * 100 +
            ($data['denom_50'] ?? 0) * 50 +
            ($data['denom_20'] ?? 0) * 20 +
            ($data['denom_10'] ?? 0) * 10 +
            ($data['denom_5'] ?? 0) * 5 +
            ($data['denom_1'] ?? 0) * 1 +
            ($data['denom_coins'] ?? 0)
        );
    }
}
