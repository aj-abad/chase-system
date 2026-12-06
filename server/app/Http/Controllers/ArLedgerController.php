<?php

namespace App\Http\Controllers;

use App\Models\ArLedger;
use App\Models\ArLedgerItem;
use App\Models\DocStatus;
use App\Models\PayStatus;
use App\Models\SalesInvoice;
use App\Services\ArLedgerPdfService;
use App\Services\ArLedgerPostService;
use App\Services\ArLedgerUnpostService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\DB;

class ArLedgerController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $query = ArLedger::query();

        if ($search = $request->input('search')) {
            $query->where(function ($q) use ($search) {
                $q->where('id', 'like', "%{$search}%")
                    ->orWhere('collector_code', 'like', "%{$search}%")
                    ->orWhere('collector_name', 'like', "%{$search}%");
            });
        }

        if ($request->filled('status')) {
            $statuses = explode(',', $request->input('status'));
            $query->where(function ($q) use ($statuses) {
                foreach ($statuses as $status) {
                    $q->orWhere(function ($sub) use ($status) {
                        match ($status) {
                            'OPEN' => $sub->unposted()->whereNull('cancelled_reason'),
                            'POSTED' => $sub->posted(),
                            'CANCELLED' => $sub->whereNotNull('cancelled_reason'),
                            default => null,
                        };
                    });
                }
            });
        }

        if ($request->filled('collector_code')) {
            $query->where('collector_code', $request->input('collector_code'));
        }
        if ($request->filled('date_from')) {
            $query->where('created_at', '>=', $request->input('date_from'));
        }
        if ($request->filled('date_to')) {
            $query->where('created_at', '<=', $request->input('date_to').' 23:59:59');
        }
        // has_payment is tri-state: absent = all, 1 = collected against,
        // 0 = the legacy "No AR Payment" inquiry (nothing collected yet).
        if ($request->has('has_payment')) {
            $query->when(
                $request->boolean('has_payment'),
                fn ($q) => $q->where('total_collection', '>', 0),
                fn ($q) => $q->where(fn ($w) => $w->whereNull('total_collection')->orWhere('total_collection', '<=', 0)),
            );
        }

        $perPage = $request->input('per_page', 100);

        $sortBy = $request->input('sort_by', 'id');
        $sortDirection = $request->input('sort_direction', 'desc');
        $sortDirection = in_array($sortDirection, ['asc', 'desc']) ? $sortDirection : 'desc';

        $sortableColumns = [
            'id', 'created_at', 'collector_code', 'total_si', 'total_collection',
        ];

        if (in_array($sortBy, $sortableColumns)) {
            $query->orderByNullsLast($sortBy, $sortDirection);
        } else {
            $query->orderByNullsLast('id', $sortDirection);
        }

        return response()->json($query->paginate($perPage));
    }

    public function show(int $id): JsonResponse
    {
        $arl = ArLedger::with(['items'])->findOrFail($id);

        return response()->json($arl);
    }

    public function store(Request $request): JsonResponse
    {
        $request->validate([
            'collector_code' => ['required', 'string', 'max:15'],
            'collector_name' => ['nullable', 'string', 'max:30'],
            'route_id' => ['nullable', 'integer', 'exists:routes,id'],
            'si_nos' => ['required', 'array', 'min:1'],
            'si_nos.*' => ['required', 'integer'],
        ]);

        $userId = $request->user()?->id;

        // Validate each SI. AR lines are keyed by the unique id
        // (DOCNO), not the printed si_number — the printed number repeats and is
        // 0 on ~50% of invoices. ar_ledger_items.si_number stores id
        // (100% of migrated rows + the ArInvoiceLinker FK), so the picker sends
        // and store() matches id.
        $siNos = $request->input('si_nos');
        $invoices = SalesInvoice::whereIn('id', $siNos)
            ->withStatus('POSTED')
            ->withPayStatus('UNPAID')
            ->where('terms', '>', 0)
            ->get();

        if ($invoices->count() !== count($siNos)) {
            $found = $invoices->pluck('id')->toArray();
            $missing = array_diff($siNos, $found);

            return response()->json([
                'message' => 'Some SIs are invalid, not posted, already paid, or not credit sales.',
                'invalid_si_nos' => array_values($missing),
            ], 422);
        }

        // Check SIs are not already in an active (non-cancelled) AR ledger
        $existingItems = ArLedgerItem::whereIn('si_number', $siNos)
            ->whereHas('arLedger', function ($q) {
                $q->whereNull('cancelled_reason');
            })
            ->pluck('si_number')
            ->toArray();

        if (! empty($existingItems)) {
            return response()->json([
                'message' => 'Some SIs are already in an active AR ledger.',
                'existing_si_nos' => $existingItems,
            ], 422);
        }

        $arl = DB::transaction(function () use ($request, $invoices, $userId) {
            $arl = ArLedger::create([
                'doc_status_id' => DocStatus::idFor('OPEN'),
                'collector_code' => $request->input('collector_code'),
                'collector_name' => $request->input('collector_name', ''),
                'route_id' => $request->input('route_id'),
                'total_si' => $invoices->sum('si_amount'),
                'total_collection' => 0,
                'created_by' => $userId,
            ]);

            foreach ($invoices as $si) {
                $arl->items()->create([
                    'si_number' => $si->id,
                    'sales_invoice_id' => $si->id,
                    'doc_date' => $si->doc_date,
                    'si_date' => $si->si_date,
                    'customer_code' => $si->customer?->code ?? $si->company,
                    'company' => $si->company,
                    'salesman_id' => $si->salesman_id,
                    'si_amount' => $si->si_amount,
                    'si_vat' => $si->si_vat,
                    'si_qty' => $si->si_qty,
                    'si_cost' => $si->si_cost,
                    'return_amount' => $si->return_amount ?? 0,
                    'pay_amount' => 0,
                    'balance' => ($si->si_amount ?? 0) - ($si->return_amount ?? 0),
                    'pay_status_id' => PayStatus::idFor('UNPAID'),
                    'created_by' => $userId,
                ]);
            }

            return $arl;
        });

        return response()->json($arl->load('items'), 201);
    }

    public function update(Request $request, int $id): JsonResponse
    {
        $arl = ArLedger::findOrFail($id);

        if ($arl->status !== 'OPEN') {
            return response()->json(['message' => 'Only OPEN AR ledgers can be edited.'], 422);
        }

        $validated = $request->validate([
            'collector_code' => ['sometimes', 'string', 'max:15'],
            'collector_name' => ['nullable', 'string', 'max:30'],
            'route_id' => ['nullable', 'integer', 'exists:routes,id'],
        ]);

        $validated['updated_by'] = $request->user()?->id;
        $arl->update($validated);

        return response()->json($arl->fresh()->load('items'));
    }

    public function post(int $id, Request $request): JsonResponse
    {
        $arl = ArLedger::findOrFail($id);

        try {
            $arl = ArLedgerPostService::post($arl, $request->user()?->id);
        } catch (\RuntimeException $e) {
            return response()->json(['message' => $e->getMessage()], 422);
        }

        return response()->json($arl->load('items'));
    }

    public function cancel(int $id, Request $request): JsonResponse
    {
        $request->validate([
            'cancelled_reason' => ['required', 'string', 'max:30'],
        ]);

        $arl = ArLedger::findOrFail($id);

        if ($arl->status !== 'OPEN') {
            return response()->json(['message' => 'Only OPEN AR ledgers can be cancelled.'], 422);
        }

        $arl->update([
            'cancelled_reason' => $request->input('cancelled_reason'),
            'cancelled_by_id' => $request->user()?->id,
            'cancelled_at' => now(),
            'updated_by' => $request->user()?->id,
        ]);

        return response()->json($arl->fresh()->load('items'));
    }

    public function unpost(int $id, Request $request): JsonResponse
    {
        $request->validate([
            'unposted_reason' => ['nullable', 'string', 'max:100'],
        ]);

        $arl = ArLedger::findOrFail($id);

        try {
            $arl = ArLedgerUnpostService::unpost($arl, $request->input('unposted_reason'), $request->user()?->id);
        } catch (\RuntimeException $e) {
            return response()->json(['message' => $e->getMessage()], 422);
        }

        return response()->json($arl->fresh()->load('items'));
    }

    public function destroy(int $id): JsonResponse
    {
        $arl = ArLedger::findOrFail($id);

        if ($arl->status !== 'OPEN') {
            return response()->json(['message' => 'Only OPEN AR ledgers can be deleted.'], 422);
        }

        $arl->delete();

        return response()->json(null, 204);
    }

    /**
     * The AR COLLECTION LIST handed to the collector. Any live ledger prints;
     * a second print announces itself as a reprint.
     */
    public function print(int $id, Request $request): Response|JsonResponse
    {
        $arl = ArLedger::findOrFail($id);

        if ($arl->status === 'CANCELLED') {
            return response()->json(['message' => 'A cancelled AR ledger cannot be printed.'], 422);
        }

        $arl->logAuditAction($arl->lastAuditedAt('printed') ? 'reprinted' : 'printed');

        return response(ArLedgerPdfService::generate($arl), 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => "inline; filename=\"ARL-{$arl->id}.pdf\"",
        ]);
    }

    /**
     * Record a payment against an AR ledger line.
     */
    public function recordPayment(int $id, int $lineId, Request $request): JsonResponse
    {
        $arl = ArLedger::findOrFail($id);

        if ($arl->status !== 'OPEN') {
            return response()->json(['message' => 'Only OPEN AR ledgers can accept payments.'], 422);
        }

        $request->validate([
            // Note: API param renamed from `pay_type` to `payment_method`
            // alongside the column rename in 1.5 — different domain from
            // the SI/OS pay_type (CASH/CREDIT). This is the AR collection
            // payment method.
            'payment_method' => ['required', 'string', 'in:CASH,CHECK,CM,CN'],
            'amount' => ['required', 'numeric', 'gt:0'],
            'pay_ref_no' => ['nullable', 'string', 'max:20'],
            'pay_ref_date' => ['nullable', 'date'],
        ]);

        $line = ArLedgerItem::where('ar_ledger_id', $id)
            ->where('id', $lineId)
            ->firstOrFail();

        $amount = (float) $request->input('amount');
        $balance = (float) ($line->balance ?? 0);

        if ($amount > $balance) {
            return response()->json([
                'message' => "Payment amount ({$amount}) exceeds line balance ({$balance}).",
            ], 422);
        }

        $line->payment_method = $request->input('payment_method');
        $line->payment_method_amount = $amount;
        $line->pay_amount = ($line->pay_amount ?? 0) + $amount;
        $line->balance = ($line->si_amount ?? 0) - $line->pay_amount - ($line->return_amount ?? 0);
        $line->pay_ref_no = $request->input('pay_ref_no');
        $line->pay_ref_date = $request->input('pay_ref_date');
        $line->updated_by = $request->user()?->id;

        if ($line->balance <= 0) {
            $line->pay_status_id = PayStatus::idFor('PAID');
            $line->balance = 0;
        }

        $line->save();

        // Recalculate header total_collection
        $arl->total_collection = $arl->items()->sum('pay_amount');
        $arl->updated_by = $request->user()?->id;
        $arl->save();

        return response()->json($arl->fresh()->load('items'));
    }

    /**
     * List sales invoices eligible for AR-ledger collection: POSTED, UNPAID,
     * on credit terms, and not already committed to an active (non-cancelled)
     * AR ledger. Filterable by ar_code — the collection-queue code stamped on
     * the invoice at dispatch surrender — plus salesman, customer and a
     * free-text search. Replaces the manual comma-separated SI entry.
     */
    public function selectableInvoices(Request $request): JsonResponse
    {
        $query = SalesInvoice::query()
            ->with(['customer:id,code,name', 'salesman:id,name'])
            ->withStatus('POSTED')
            ->withPayStatus('UNPAID')
            ->where('terms', '>', 0)
            ->whereNotExists(function ($q) {
                // ar_ledger_items.si_number stores the invoice's id
                // (the unique DOCNO), so correlate on id — not the
                // printed si_number, which repeats and is 0 on ~50% of rows.
                $q->select(DB::raw(1))
                    ->from('ar_ledger_items as ali')
                    ->join('ar_ledgers as al', 'al.id', '=', 'ali.ar_ledger_id')
                    ->whereColumn('ali.si_number', 'sales_invoices.id')
                    ->whereNull('al.cancelled_reason')
                    ->whereNull('al.deleted_at');
            });

        if ($request->filled('ar_code')) {
            $query->whereIn('ar_code', explode(',', $request->input('ar_code')));
        }
        if ($request->filled('salesman_id')) {
            $query->whereIn('salesman_id', explode(',', $request->input('salesman_id')));
        }
        if ($request->filled('customer_id')) {
            $query->where('customer_id', $request->input('customer_id'));
        }
        if ($search = $request->input('search')) {
            $query->where(function ($q) use ($search) {
                $q->where('si_number', 'like', "%{$search}%")
                    ->orWhere('company', 'ilike', "%{$search}%")
                    ->orWhereHas('customer', fn ($cq) => $cq
                        ->where('name', 'ilike', "%{$search}%")
                        ->orWhere('code', 'ilike', "%{$search}%"));
            });
        }

        $query->orderByNullsLast('si_date', 'desc');

        return response()->json($query->paginate($request->input('per_page', 25)));
    }

    /**
     * AR aging report grouped by customer.
     */
    public function aging(Request $request): JsonResponse
    {
        $asOfDate = $request->input('as_of_date', now()->toDateString());

        $query = ArLedgerItem::query()
            ->select('customer_code', 'company')
            ->selectRaw('
                round(sum(case when ? - coalesce(si_date, doc_date) <= 30 then balance else 0 end)::numeric, 2) as current',
                [$asOfDate])
            ->selectRaw('
                round(sum(case when ? - coalesce(si_date, doc_date) between 31 and 60 then balance else 0 end)::numeric, 2) as days_30',
                [$asOfDate])
            ->selectRaw('
                round(sum(case when ? - coalesce(si_date, doc_date) between 61 and 90 then balance else 0 end)::numeric, 2) as days_60',
                [$asOfDate])
            ->selectRaw('
                round(sum(case when ? - coalesce(si_date, doc_date) between 91 and 120 then balance else 0 end)::numeric, 2) as days_90',
                [$asOfDate])
            ->selectRaw('
                round(sum(case when ? - coalesce(si_date, doc_date) > 120 then balance else 0 end)::numeric, 2) as over_90',
                [$asOfDate])
            ->selectRaw('round(sum(balance)::numeric, 2) as total')
            ->where('balance', '>', 0)
            ->whereHas('arLedger', function ($q) {
                $q->whereNull('cancelled_reason');
            });

        if ($request->filled('customer_code')) {
            $query->where('customer_code', $request->input('customer_code'));
        }
        if ($request->filled('salesman_id')) {
            $query->whereIn('salesman_id', explode(',', $request->input('salesman_id')));
        }

        $aging = $query
            ->groupBy('customer_code', 'company')
            ->orderByDesc('total')
            ->get()
            ->map(fn ($row) => [
                'customer_code' => $row->customer_code,
                'company' => $row->company,
                'current' => (float) $row->current,
                'days_30' => (float) $row->days_30,
                'days_60' => (float) $row->days_60,
                'days_90' => (float) $row->days_90,
                'over_90' => (float) $row->over_90,
                'total' => (float) $row->total,
            ]);

        return response()->json(['data' => $aging]);
    }
}
