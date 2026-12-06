<?php

namespace App\Http\Controllers;

use App\Models\Customer;
use App\Models\CustomerHistory;
use App\Services\CodeGeneratorService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class CustomerController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $query = Customer::with(['salesman', 'customerGroup', 'customerType', 'route']);

        if ($search = $request->input('search')) {
            $query->where(function ($q) use ($search) {
                $q->where('code', 'ilike', "%{$search}%")
                    ->orWhere('name', 'ilike', "%{$search}%");
            });
        }

        if ($request->filled('status')) {
            $query->whereIn('status', explode(',', $request->input('status')));
        }
        if ($request->filled('customer_group_id')) {
            $query->whereIn('customer_group_id', explode(',', $request->input('customer_group_id')));
        }
        if ($request->filled('customer_type_id')) {
            $query->whereIn('customer_type_id', explode(',', $request->input('customer_type_id')));
        }
        if ($request->filled('salesman_id')) {
            $query->whereIn('salesman_id', explode(',', $request->input('salesman_id')));
        }

        $perPage = $request->input('per_page', 100);

        // Sorting
        $sortBy = $request->input('sort_by', 'code');
        $sortDirection = $request->input('sort_direction', 'asc');
        $sortDirection = in_array($sortDirection, ['asc', 'desc']) ? $sortDirection : 'asc';

        $sortableColumns = ['code', 'name', 'price_matrix', 'terms', 'status', 'updated_at'];
        $relationSorts = [
            'salesman' => ['salesmen', 'salesman_id', 'name'],
            'customer_group' => ['customer_groups', 'customer_group_id', 'name'],
        ];

        if (isset($relationSorts[$sortBy])) {
            [$table, $foreignKey, $relColumn] = $relationSorts[$sortBy];
            $query->leftJoin($table, "customers.{$foreignKey}", '=', "{$table}.id")
                ->orderByNullsLast("{$table}.{$relColumn}", $sortDirection)
                ->select('customers.*');
        } elseif (in_array($sortBy, $sortableColumns)) {
            $query->orderByNullsLast($sortBy, $sortDirection);
        } else {
            $query->orderByNullsLast('code', $sortDirection);
        }

        return response()->json($query->paginate($perPage));
    }

    public function show(int $id): JsonResponse
    {
        $customer = Customer::with(['salesman', 'customerGroup', 'customerType', 'route'])
            ->findOrFail($id);

        return response()->json($customer);
    }

    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate($this->validationRules());

        $validated['status'] = $validated['status'] ?? 'ACTIVE';
        $validated['credit_balance'] = 0;
        $validated['credit_memo'] = 0;
        $validated['deposit'] = 0;
        $validated['created_by'] = $request->user()?->id;

        // `code` is server-issued (C200108, C200109, …) unless one is supplied.
        $customer = DB::transaction(fn () => Customer::create(
            CodeGeneratorService::fill('customers', $validated),
        ));

        return response()->json($customer->load(['salesman', 'customerGroup', 'customerType', 'route']), 201);
    }

    public function update(Request $request, int $id): JsonResponse
    {
        $customer = Customer::findOrFail($id);

        $validated = $request->validate($this->validationRules(true, $id));

        // Protect read-only fields
        $readOnlyFields = ['credit_balance', 'credit_memo', 'deposit', 'due_amount', 'principal_amount', 'penalty_amount'];
        foreach ($readOnlyFields as $field) {
            unset($validated[$field]);
        }

        $validated['updated_by'] = $request->user()?->id;

        $customer->update($validated);

        return response()->json($customer->load(['salesman', 'customerGroup', 'customerType', 'route']));
    }

    public function destroy(int $id): JsonResponse
    {
        $customer = Customer::findOrFail($id);
        $customer->delete();

        return response()->json(null, 204);
    }

    /**
     * Customer AR ledger: posted sales-invoice charges (with payments applied) and
     * posted credit-memo credits, merged chronologically with a running outstanding
     * balance. Legacy CUSTHIST carried no payments/balance, so the true AR position
     * is reconstructed from the live SI (si_amount / pay_amount) + CM (cm_amount) data.
     */
    public function ledger(int $id, Request $request): JsonResponse
    {
        $customer = Customer::findOrFail($id);

        $from = $request->input('from');
        $to = $request->input('to');

        $charges = DB::table('sales_invoices')
            ->where('customer_id', $customer->id)
            ->where('doc_status_id', 7) // POSTED
            ->whereNull('deleted_at')
            ->when($from, fn ($q) => $q->whereRaw('COALESCE(si_date, doc_date) >= ?', [$from]))
            ->when($to, fn ($q) => $q->whereRaw('COALESCE(si_date, doc_date) <= ?', [$to]))
            ->selectRaw(
                "id AS src_id, 'SI' AS src, "
                .'COALESCE(NULLIF(si_number, 0), id)::text AS doc_no, '
                .'COALESCE(si_date, doc_date) AS txn_date, '
                ."'SALES INVOICE' AS type, "
                .'COALESCE(si_amount, 0) AS charge, '
                .'COALESCE(pay_amount, 0) AS payment, '
                .'0::numeric AS credit'
            );

        $credits = DB::table('credit_memos')
            ->where('customer_id', $customer->id)
            ->where('doc_status_id', 7) // POSTED
            ->whereNull('deleted_at')
            ->when($from, fn ($q) => $q->whereRaw('cm_date >= ?', [$from]))
            ->when($to, fn ($q) => $q->whereRaw('cm_date <= ?', [$to]))
            ->selectRaw(
                "id AS src_id, 'CM' AS src, "
                .'COALESCE(NULLIF(id, 0), id)::text AS doc_no, '
                .'cm_date AS txn_date, '
                ."'CREDIT MEMO' AS type, "
                .'0::numeric AS charge, '
                .'0::numeric AS payment, '
                .'COALESCE(cm_amount, 0) AS credit'
            );

        $union = $charges->unionAll($credits);

        // Opening balance = the running balance as of the day before `from` (0 when no `from`),
        // so a date-filtered view stays a true account balance instead of restarting at zero.
        $openingBalance = 0.0;
        if ($from) {
            $siBefore = (float) DB::table('sales_invoices')
                ->where('customer_id', $customer->id)->where('doc_status_id', 7)->whereNull('deleted_at')
                ->whereRaw('COALESCE(si_date, doc_date) < ?', [$from])
                ->selectRaw('COALESCE(SUM(si_amount), 0) - COALESCE(SUM(pay_amount), 0) AS bal')
                ->value('bal');
            $cmBefore = (float) DB::table('credit_memos')
                ->where('customer_id', $customer->id)->where('doc_status_id', 7)->whereNull('deleted_at')
                ->whereRaw('cm_date < ?', [$from])
                ->selectRaw('COALESCE(SUM(cm_amount), 0) AS c')
                ->value('c');
            $openingBalance = $siBefore - $cmBefore;
        }
        // Server-computed float → safe to inline as a numeric literal (sidesteps select-binding order).
        $openingLiteral = number_format($openingBalance, 4, '.', '');

        // Running balance accumulates oldest-first atop the opening balance; displayed newest-first.
        $withBalance = DB::query()->fromSub($union, 'l')->selectRaw(
            "l.*, ({$openingLiteral} + SUM(l.charge - l.payment - l.credit) "
            .'OVER (ORDER BY l.txn_date ASC, l.src ASC, l.src_id ASC)) AS running_balance'
        );

        $rows = DB::query()->fromSub($withBalance, 'led')
            ->orderByDesc('txn_date')
            ->orderByDesc('src')
            ->orderByDesc('src_id')
            ->paginate((int) $request->input('per_page', 50));

        // Summary is period-scoped to [from, to]; closing (outstanding) = opening + period movement.
        $siAgg = DB::table('sales_invoices')
            ->where('customer_id', $customer->id)->where('doc_status_id', 7)->whereNull('deleted_at')
            ->when($from, fn ($q) => $q->whereRaw('COALESCE(si_date, doc_date) >= ?', [$from]))
            ->when($to, fn ($q) => $q->whereRaw('COALESCE(si_date, doc_date) <= ?', [$to]))
            ->selectRaw('COALESCE(SUM(si_amount), 0) AS charge, COALESCE(SUM(pay_amount), 0) AS paid, COUNT(*) AS n')
            ->first();
        $cmAgg = DB::table('credit_memos')
            ->where('customer_id', $customer->id)->where('doc_status_id', 7)->whereNull('deleted_at')
            ->when($from, fn ($q) => $q->whereRaw('cm_date >= ?', [$from]))
            ->when($to, fn ($q) => $q->whereRaw('cm_date <= ?', [$to]))
            ->selectRaw('COALESCE(SUM(cm_amount), 0) AS credit, COUNT(*) AS n')
            ->first();

        $periodCharge = (float) $siAgg->charge;
        $periodPaid = (float) $siAgg->paid;
        $periodCredit = (float) $cmAgg->credit;

        return response()->json(array_merge($rows->toArray(), [
            'summary' => [
                'movement_count' => (int) $siAgg->n + (int) $cmAgg->n,
                'opening_balance' => $openingBalance,
                'total_charge' => $periodCharge,
                'total_paid' => $periodPaid,
                'total_credit' => $periodCredit,
                'outstanding' => $openingBalance + $periodCharge - $periodPaid - $periodCredit,
                'credit_limit' => (float) ($customer->credit_limit ?? 0),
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
                $isUpdate ? "unique:customers,code,{$id}" : 'unique:customers,code',
            ],
            'name' => [$isUpdate ? 'sometimes' : 'required', 'string', 'max:40'],
            'address_1' => ['nullable', 'string', 'max:50'],
            'address_2' => ['nullable', 'string', 'max:50'],
            'area_code' => ['nullable', 'string', 'max:4'],
            'zip_code' => ['nullable', 'string', 'max:4'],
            'contact' => ['nullable', 'string', 'max:50'],
            'email' => ['nullable', 'string', 'max:60'],
            'phone_1' => ['nullable', 'string', 'max:20'],
            'phone_2' => ['nullable', 'string', 'max:20'],
            'phone_3' => ['nullable', 'string', 'max:20'],
            'tin' => ['nullable', 'string', 'max:30'],
            'account_number' => ['nullable', 'string', 'max:25'],
            'remarks' => ['nullable', 'string', 'max:30'],

            // Classification
            'salesman_id' => ['nullable', 'exists:salesmen,id'],
            'customer_group_id' => ['nullable', 'exists:customer_groups,id'],
            'customer_type_id' => ['nullable', 'exists:customer_types,id'],
            'area_name' => ['nullable', 'string', 'max:30'],
            'route_id' => ['nullable', 'integer', 'exists:routes,id'],

            // Pricing
            'price_matrix' => ['nullable', 'integer', 'between:1,7'],
            'price_scheme' => ['nullable', 'integer'],
            'discount_1' => ['nullable', 'numeric'],
            'discount_2' => ['nullable', 'numeric'],
            'discount_3' => ['nullable', 'numeric'],

            // Terms & Credit
            'terms' => ['nullable', 'numeric', 'min:0'],
            'terms_description' => ['nullable', 'string', 'max:10'],
            'pay_type' => ['nullable', 'string', 'in:CASH,CREDIT'],
            'credit_limit' => ['nullable', 'numeric', 'min:0'],

            // Penalty
            'penalty' => ['nullable', 'numeric'],
            'penalty_addon' => ['nullable', 'numeric'],
            'credit_range_1_from' => ['nullable', 'integer'],
            'credit_range_1_to' => ['nullable', 'integer'],
            'credit_range_2_from' => ['nullable', 'integer'],
            'credit_range_2_to' => ['nullable', 'integer'],
            'pay_count' => ['nullable', 'integer'],
            'payment_schedule_1' => ['nullable', 'integer'],
            'payment_schedule_2' => ['nullable', 'integer'],

            // Flags
            'status' => ['nullable', 'string', 'in:ACTIVE,INACTIVE,SUSPENDED'],
            'senior' => ['nullable', 'boolean'],
            'points_enabled' => ['nullable', 'boolean'],
            'credit_enabled' => ['nullable', 'boolean'],
            'wholesale' => ['nullable', 'boolean'],
            'discount_enabled' => ['nullable', 'boolean'],
            'sc' => ['nullable', 'numeric'],
            'print_type' => ['nullable', 'integer'],
            'invoicing' => ['nullable', 'string', 'in:merged,per_order'],
            'picture_path' => ['nullable', 'string', 'max:50'],
        ];
    }

    /**
     * Posted account history (legacy GetCustomerHistory, over CUSTHIST).
     *
     * Distinct from {@see ledger()}: the ledger reconstructs the account from
     * live documents, so it only sees what this system posted. This is the
     * migrated pre-cutover activity — the years of trading the ledger cannot
     * reach — which had been loaded by ETL and then never served.
     */
    public function history(int $id, Request $request): JsonResponse
    {
        $customer = Customer::findOrFail($id);

        $base = CustomerHistory::where('customer_id', $customer->id)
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
