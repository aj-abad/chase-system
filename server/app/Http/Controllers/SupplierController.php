<?php

namespace App\Http\Controllers;

use App\Models\Supplier;
use App\Models\SupplierHistory;
use App\Services\CodeGeneratorService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class SupplierController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $query = Supplier::query();

        if ($search = $request->input('search')) {
            $query->where(function ($q) use ($search) {
                $q->where('code', 'ilike', "%{$search}%")
                    ->orWhere('name', 'ilike', "%{$search}%");
            });
        }

        if ($request->filled('status')) {
            $query->whereIn('status', explode(',', $request->input('status')));
        }

        $perPage = $request->input('per_page', 100);

        // Sorting
        $sortBy = $request->input('sort_by', 'code');
        $sortDirection = $request->input('sort_direction', 'asc');
        $sortDirection = in_array($sortDirection, ['asc', 'desc']) ? $sortDirection : 'asc';

        $sortableColumns = ['code', 'name', 'contact_person', 'terms', 'credit_limit', 'status'];

        if (in_array($sortBy, $sortableColumns)) {
            $query->orderByNullsLast($sortBy, $sortDirection);
        } else {
            $query->orderByNullsLast('code', $sortDirection);
        }

        return response()->json($query->paginate($perPage));
    }

    public function show(int $id): JsonResponse
    {
        $supplier = Supplier::findOrFail($id);

        return response()->json($supplier);
    }

    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate($this->validationRules());

        $validated['status'] = $validated['status'] ?? 'ACTIVE';
        $validated['credit_balance'] = 0;
        $validated['debit_memo'] = 0;
        $validated['created_by'] = $request->user()?->id;

        // `code` is server-issued (V206, V207, …) unless one is supplied.
        $supplier = DB::transaction(fn () => Supplier::create(
            CodeGeneratorService::fill('suppliers', $validated),
        ));

        return response()->json($supplier, 201);
    }

    public function update(Request $request, int $id): JsonResponse
    {
        $supplier = Supplier::findOrFail($id);

        $validated = $request->validate($this->validationRules(true, $id));

        // Protect read-only fields
        unset($validated['credit_balance'], $validated['debit_memo']);

        $supplier->update($validated);

        return response()->json($supplier);
    }

    public function destroy(int $id): JsonResponse
    {
        $supplier = Supplier::findOrFail($id);
        $supplier->delete();

        return response()->json(null, 204);
    }

    /**
     * Supplier AP ledger: posted stock-receiving charges (rr_amount) with returns,
     * merged chronologically with a running balance. Charges-only — supplier payments
     * live in the separate vendor-voucher subsystem (vouchers → vendors), which is a
     * discrete migration and intentionally not wired here. A future vendor↔supplier
     * self-service link will let payments be folded in.
     */
    public function ledger(int $id, Request $request): JsonResponse
    {
        $supplier = Supplier::findOrFail($id);

        $from = $request->input('from');
        $to = $request->input('to');

        $base = DB::table('stock_receivings')
            ->where('supplier_id', $supplier->id)
            ->where('doc_status_id', 7) // POSTED
            ->whereNull('deleted_at')
            ->when($from, fn ($q) => $q->whereRaw('rr_date >= ?', [$from]))
            ->when($to, fn ($q) => $q->whereRaw('rr_date <= ?', [$to]));

        $lines = (clone $base)->selectRaw(
            'id AS src_id, '
            .'COALESCE(NULLIF(id, 0), id)::text AS doc_no, '
            .'rr_date AS txn_date, '
            ."'STOCK RECEIVING' AS type, "
            .'COALESCE(rr_amount, 0) AS charge, '
            .'COALESCE(return_amount, 0) AS return_amount'
        );

        // Opening balance = the running balance as of the day before `from` (0 when no `from`),
        // so a date-filtered view stays a true account balance instead of restarting at zero.
        $openingBalance = 0.0;
        if ($from) {
            $openingBalance = (float) DB::table('stock_receivings')
                ->where('supplier_id', $supplier->id)->where('doc_status_id', 7)->whereNull('deleted_at')
                ->whereRaw('rr_date < ?', [$from])
                ->selectRaw('COALESCE(SUM(rr_amount), 0) - COALESCE(SUM(return_amount), 0) AS bal')
                ->value('bal');
        }
        // Server-computed float → safe to inline as a numeric literal (sidesteps select-binding order).
        $openingLiteral = number_format($openingBalance, 4, '.', '');

        // Running balance accumulates oldest-first atop the opening balance; displayed newest-first.
        $withBalance = DB::query()->fromSub($lines, 'l')->selectRaw(
            "l.*, ({$openingLiteral} + SUM(l.charge - l.return_amount) "
            .'OVER (ORDER BY l.txn_date ASC, l.src_id ASC)) AS running_balance'
        );

        $rows = DB::query()->fromSub($withBalance, 'led')
            ->orderByDesc('txn_date')
            ->orderByDesc('src_id')
            ->paginate((int) $request->input('per_page', 50));

        // $base already carries the [from, to] filter, so this summary is period-scoped.
        $agg = (clone $base)
            ->selectRaw('COALESCE(SUM(rr_amount), 0) AS charge, COALESCE(SUM(return_amount), 0) AS ret, COUNT(*) AS n')
            ->first();

        $periodCharge = (float) $agg->charge;
        $periodReturn = (float) $agg->ret;

        return response()->json(array_merge($rows->toArray(), [
            'summary' => [
                'movement_count' => (int) $agg->n,
                'opening_balance' => $openingBalance,
                'total_charge' => $periodCharge,
                'total_return' => $periodReturn,
                'net' => $openingBalance + $periodCharge - $periodReturn,
                'filtered' => (bool) ($from || $to),
            ],
        ]));
    }

    private function validationRules(bool $isUpdate = false, ?int $id = null): array
    {
        return [
            // Optional on create — CodeGeneratorService fills it in when omitted.
            'code' => [
                'sometimes', 'nullable',
                'string', 'max:15',
                $isUpdate ? "unique:suppliers,code,{$id}" : 'unique:suppliers,code',
            ],
            'name' => [$isUpdate ? 'sometimes' : 'required', 'string', 'max:100'],
            'address_street' => ['nullable', 'string', 'max:100'],
            'address_other' => ['nullable', 'string', 'max:100'],
            'zip_code' => ['nullable', 'string', 'max:10'],
            'email' => ['nullable', 'string', 'max:100'],
            'contact_person' => ['nullable', 'string', 'max:60'],
            'contact_position' => ['nullable', 'string', 'max:30'],
            'remarks' => ['nullable', 'string', 'max:60'],
            'phone_1' => ['nullable', 'string', 'max:30'],
            'phone_2' => ['nullable', 'string', 'max:30'],
            'phone_3' => ['nullable', 'string', 'max:30'],

            // Terms & pricing
            'terms' => ['nullable', 'numeric', 'min:0'],
            'discount_4' => ['nullable', 'numeric'],
            'discount_5' => ['nullable', 'numeric'],
            'discount_6' => ['nullable', 'numeric'],
            'discount_7' => ['nullable', 'numeric'],

            // Ordering
            'min_order' => ['nullable', 'numeric', 'min:0'],
            'multiplier' => ['nullable', 'numeric'],
            'visit_frequency' => ['nullable', 'numeric'],
            'delivery_days' => ['nullable', 'numeric'],

            // Credit & status
            'status' => ['nullable', 'string', 'in:ACTIVE,INACTIVE'],
            'credit_limit' => ['nullable', 'numeric', 'min:0'],
        ];
    }

    /**
     * Posted account history (legacy GetSupplierHistory, over SUPPHIST).
     *
     * Distinct from {@see ledger()}: the ledger reconstructs the account from
     * live documents, so it only sees what this system posted. This is the
     * migrated pre-cutover activity — the years of trading the ledger cannot
     * reach — which had been loaded by ETL and then never served.
     */
    public function history(int $id, Request $request): JsonResponse
    {
        $supplier = Supplier::findOrFail($id);

        $base = SupplierHistory::where('supplier_id', $supplier->id)
            ->when($request->input('from'), fn ($q, $v) => $q->whereDate('transaction_date', '>=', $v))
            ->when($request->input('to'), fn ($q, $v) => $q->whereDate('transaction_date', '<=', $v))
            ->when($request->input('type'), fn ($q, $v) => $q->whereIn('type', explode(',', $v)))
            ->when($request->input('search'), fn ($q, $v) => $q->where(fn ($w) => $w
                // doc_no is an integer column, so it has to be cast before ILIKE.
                ->whereRaw('doc_no::text ILIKE ?', ["%{$v}%"])
                ->orWhere('ref_no', 'ilike', "%{$v}%")
                ->orWhere('description', 'ilike', "%{$v}%")));

        $summary = (clone $base)->selectRaw(
            'COUNT(*) AS entry_count, '
            .'COALESCE(SUM(amount), 0) AS total_amount, '
            .'COALESCE(SUM(amount_2), 0) AS total_amount_2'
        )->first();

        $rows = (clone $base)
            ->orderByDesc('transaction_date')
            ->orderByDesc('control_no')
            ->orderByDesc('id')
            ->paginate((int) $request->input('per_page', 50));

        return response()->json(array_merge($rows->toArray(), [
            'summary' => [
                'entry_count' => (int) $summary->entry_count,
                'total_amount' => (float) $summary->total_amount,
                'total_amount_2' => (float) $summary->total_amount_2,
                // The closing balance of the newest entry, which is the figure
                // the legacy browse footed the history with.
                'last_balance' => (float) ((clone $base)
                    ->orderByDesc('transaction_date')->orderByDesc('control_no')->orderByDesc('id')
                    ->value('balance') ?? 0),
            ],
        ]));
    }
}
