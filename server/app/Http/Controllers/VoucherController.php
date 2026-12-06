<?php

namespace App\Http\Controllers;

use App\Events\EntityChanged;
use App\Http\Controllers\Concerns\DiffsLineItems;
use App\Models\DocStatus;
use App\Models\Voucher;
use App\Services\VoucherComputeService;
use App\Services\VoucherNumberService;
use App\Services\VoucherPdfService;
use App\Services\VoucherPostService;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\DB;

class VoucherController extends Controller
{
    use DiffsLineItems;

    private const ENDPOINT = 'vouchers';

    public function index(Request $request): JsonResponse
    {
        $query = Voucher::with(['vendor:id,name']);

        if ($search = $request->input('search')) {
            $query->where(function ($q) use ($search) {
                $q->where('vouchers.legacy_voucher_no', 'ilike', "%{$search}%")
                    ->orWhere('vouchers.pay_to', 'ilike', "%{$search}%")
                    ->orWhere('vouchers.invoice_no', 'ilike', "%{$search}%")
                    ->orWhere('vouchers.particulars', 'ilike', "%{$search}%")
                    ->orWhereHas('vendor', fn ($vq) => $vq->where('name', 'ilike', "%{$search}%"));
            });
        }

        if ($request->filled('doc_status_id')) {
            $query->whereIn('doc_status_id', explode(',', $request->input('doc_status_id')));
        }
        if ($request->filled('vendor_id')) {
            $query->whereIn('vendor_id', explode(',', $request->input('vendor_id')));
        }
        if ($request->filled('voucher_type')) {
            $query->whereIn('voucher_type', explode(',', $request->input('voucher_type')));
        }
        if ($request->filled('date_from')) {
            $query->where('date', '>=', $request->input('date_from'));
        }
        if ($request->filled('date_to')) {
            $query->where('date', '<=', $request->input('date_to'));
        }

        $perPage = $request->input('per_page', 100);
        $sortBy = $request->input('sort_by', 'id');
        $sortDirection = in_array($request->input('sort_direction'), ['asc', 'desc']) ? $request->input('sort_direction') : 'desc';

        $sortable = ['id', 'date', 'amount', 'check_amount', 'legacy_voucher_no', 'voucher_type', 'date_posted'];
        if ($sortBy === 'doc_status') {
            $query->orderByDocStatusWorkflow($sortDirection);
        } elseif ($sortBy === 'vendor') {
            $query->leftJoin('vendors', 'vouchers.vendor_id', '=', 'vendors.id')
                ->orderByRaw("vendors.name {$sortDirection} nulls last")
                ->select('vouchers.*');
        } elseif (in_array($sortBy, $sortable)) {
            $query->orderByNullsLast($sortBy, $sortDirection);
        } else {
            $query->orderByNullsLast('id', $sortDirection);
        }

        return response()->json($query->paginate($perPage));
    }

    /**
     * Open AP aging — outstanding payables entered as OPEN (not-yet-disbursed)
     * vouchers, aged by the earliest vendor-invoice due date and grouped by vendor.
     *
     * Scope is deliberate and data-grounded (see the 2026-06-21 AP triage):
     *  - POSTED vouchers are settled disbursements → excluded (only OPEN is owed).
     *  - stock_receivings are NOT a payable source here: their pay_status is UNPAID
     *    on 100% of rows with pay_amount = 0 (no payment-application data migrated),
     *    so they cannot yield a true outstanding balance.
     *  - vendors (AP payees) carry no link to suppliers (item-supply side), so this
     *    ages by vendor, not supplier.
     *
     * Buckets: 0-30 / 31-60 / 61-90 / 90+ days past the aging anchor.
     */
    public function openAp(Request $request): JsonResponse
    {
        $vouchers = Voucher::query()
            ->where('doc_status_id', DocStatus::idFor('OPEN'))
            ->with([
                'vendor:id,name',
                'vendorInvoices:id,voucher_id,due_date,invoice_date,net_amount,amount',
            ])
            ->get();

        $today = Carbon::today();
        $vendors = [];
        $details = [];

        foreach ($vouchers as $v) {
            // Outstanding = the cheque/voucher amount; fall back to the summed
            // invoice net when the header amount isn't filled yet.
            $outstanding = (float) ($v->check_amount ?: $v->amount ?: 0);
            if ($outstanding <= 0) {
                $outstanding = (float) $v->vendorInvoices->sum(fn ($i) => (float) ($i->net_amount ?: $i->amount ?: 0));
            }
            if ($outstanding <= 0) {
                continue;
            }

            // Aging anchor: earliest invoice due date, then earliest invoice date,
            // then the voucher date. Version-proof signed day delta (positive = old).
            $anchor = $v->vendorInvoices->min('due_date')
                ?? $v->vendorInvoices->min('invoice_date')
                ?? $v->date;
            $days = $anchor
                ? (int) floor(($today->timestamp - Carbon::parse($anchor)->startOfDay()->timestamp) / 86400)
                : 0;
            $bucket = match (true) {
                $days <= 30 => 'b0_30',
                $days <= 60 => 'b31_60',
                $days <= 90 => 'b61_90',
                default => 'b90_plus',
            };

            $vid = $v->vendor_id ?? 0;
            if (! isset($vendors[$vid])) {
                $vendors[$vid] = [
                    'vendor_id' => $v->vendor_id,
                    'vendor' => $v->vendor?->name ?? $v->pay_to ?? '(no vendor)',
                    'b0_30' => 0.0, 'b31_60' => 0.0, 'b61_90' => 0.0, 'b90_plus' => 0.0,
                    'total' => 0.0, 'voucher_count' => 0,
                ];
            }
            $vendors[$vid][$bucket] += $outstanding;
            $vendors[$vid]['total'] += $outstanding;
            $vendors[$vid]['voucher_count']++;

            $details[] = [
                'id' => $v->id,
                'voucher_code' => $v->voucher_code ?? $v->legacy_voucher_no ?? $v->id,
                'vendor' => $v->vendor?->name ?? $v->pay_to ?? '(no vendor)',
                'date' => $v->date,
                'due_date' => $anchor,
                'days' => max(0, $days),
                'bucket' => $bucket,
                'amount' => round($outstanding, 2),
            ];
        }

        $round = fn (array $r) => array_map(
            fn ($val, $k) => in_array($k, ['vendor_id', 'vendor', 'voucher_count'], true) ? $val : round((float) $val, 2),
            $r,
            array_keys($r),
        );

        $rows = array_map(fn ($r) => array_combine(array_keys($r), $round($r)), array_values($vendors));
        usort($rows, fn ($a, $b) => $b['total'] <=> $a['total']);

        $totals = ['b0_30' => 0.0, 'b31_60' => 0.0, 'b61_90' => 0.0, 'b90_plus' => 0.0, 'total' => 0.0, 'voucher_count' => 0];
        foreach ($rows as $r) {
            foreach (array_keys($totals) as $k) {
                $totals[$k] += $r[$k];
            }
        }
        foreach (['b0_30', 'b31_60', 'b61_90', 'b90_plus', 'total'] as $k) {
            $totals[$k] = round($totals[$k], 2);
        }

        usort($details, fn ($a, $b) => $b['days'] <=> $a['days']);

        return response()->json([
            'as_of' => $today->toDateString(),
            'buckets' => ['0-30', '31-60', '61-90', '90+'],
            'rows' => $rows,
            'details' => $details,
            'totals' => $totals,
        ]);
    }

    public function show(int $id): JsonResponse
    {
        return response()->json(Voucher::with(self::detailRelations())->findOrFail($id));
    }

    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate($this->headerRules());
        $this->validateLines($request);

        $validated['doc_status_id'] = DocStatus::idFor('OPEN');
        $validated['created_by'] = $request->user()?->id;

        $voucher = DB::transaction(function () use ($validated, $request) {
            // Assign the dual-counter voucher number/code at create (legacy assigns
            // it at "New"); the per-type series follows is_expense.
            if (empty($validated['legacy_voucher_no'])) {
                $assigned = VoucherNumberService::next(($validated['is_expense'] ?? 'N') === 'Y' ? 'EXPENSE' : 'SUPPLIER');
                $validated['legacy_voucher_no'] = $assigned['voucher_no'];
                $validated['voucher_code'] = $validated['voucher_code'] ?? $assigned['voucher_code'];
            }

            $voucher = Voucher::create($validated);
            $this->syncVoucherLines($voucher, $request);

            // Roll up header totals from the saved lines (of_computeinvoice).
            VoucherComputeService::recompute($voucher);
            $voucher->save();

            return $voucher;
        });

        EntityChanged::dispatch(self::ENDPOINT, $voucher->id, 'created');

        return response()->json($voucher->fresh()->load(self::detailRelations()), 201);
    }

    public function update(Request $request, int $id): JsonResponse
    {
        $voucher = Voucher::findOrFail($id);

        if ($voucher->doc_status_name !== 'OPEN') {
            return response()->json(['message' => 'Only OPEN vouchers can be edited.'], 422);
        }

        $validated = $request->validate($this->headerRules(true));
        $validated['updated_by'] = $request->user()?->id;

        DB::transaction(function () use ($voucher, $validated, $request) {
            $voucher->update($validated);

            // Diff/upsert each provided line collection (see DiffsLineItems) so the
            // audit trail reflects real per-line edits, not delete-and-reinsert.
            if ($request->has('deductions') || $request->has('accounts') || $request->has('adjustments') || $request->has('invoices')) {
                $this->validateLines($request);
                $this->syncVoucherLines($voucher, $request);

                // Keep header totals in step with the new lines (of_computeinvoice).
                VoucherComputeService::recompute($voucher->refresh());
                $voucher->save();
            }
        });

        EntityChanged::dispatch(self::ENDPOINT, $voucher->id, 'updated');

        return response()->json($voucher->fresh()->load(self::detailRelations()));
    }

    public function post(int $id, Request $request): JsonResponse
    {
        $voucher = Voucher::findOrFail($id);

        try {
            $voucher = VoucherPostService::post($voucher, $request->user()?->id);
        } catch (\RuntimeException $e) {
            return response()->json(['message' => $e->getMessage()], 422);
        }

        EntityChanged::dispatch(self::ENDPOINT, $voucher->id, 'posted');

        return response()->json($voucher->fresh()->load(self::detailRelations()));
    }

    public function unpost(int $id, Request $request): JsonResponse
    {
        $request->validate(['unposted_reason' => ['required', 'string', 'max:100']]);

        $voucher = Voucher::findOrFail($id);

        try {
            $voucher = VoucherPostService::unpost($voucher, $request->input('unposted_reason'), $request->user()?->id);
        } catch (\RuntimeException $e) {
            return response()->json(['message' => $e->getMessage()], 422);
        }

        EntityChanged::dispatch(self::ENDPOINT, $voucher->id, 'unposted');

        return response()->json($voucher->fresh()->load(self::detailRelations()));
    }

    public function cancel(int $id, Request $request): JsonResponse
    {
        $request->validate(['cancelled_reason' => ['required', 'string', 'max:30']]);

        $voucher = Voucher::findOrFail($id);

        // Legacy cancels a posted voucher (writing a GL reversal) as well as an
        // open one; only an already-cancelled voucher is rejected (in the service).
        try {
            $voucher = VoucherPostService::cancel($voucher, $request->input('cancelled_reason'), $request->user()?->id);
        } catch (\RuntimeException $e) {
            return response()->json(['message' => $e->getMessage()], 422);
        }

        EntityChanged::dispatch(self::ENDPOINT, $voucher->id, 'cancelled');

        return response()->json($voucher->fresh()->load(self::detailRelations()));
    }

    public function destroy(int $id, Request $request): JsonResponse
    {
        $voucher = Voucher::findOrFail($id);

        if ($voucher->doc_status_name !== 'OPEN') {
            return response()->json(['message' => 'Only OPEN vouchers can be deleted.'], 422);
        }

        $voucher->delete();
        EntityChanged::dispatch(self::ENDPOINT, $id, 'deleted');

        return response()->json(null, 204);
    }

    /**
     * Render the disbursement-voucher PDF. A POSTED voucher prints (reprints on
     * subsequent calls); dev prints any status. Posting/check-printing stay
     * separate actions (the bank-check layout is a follow-up).
     */
    public function print(int $id, Request $request): Response|JsonResponse
    {
        $voucher = Voucher::findOrFail($id);
        $isDev = app()->environment('local', 'development');

        if ($voucher->doc_status_name !== 'POSTED' && ! $isDev) {
            return response()->json(['message' => 'Only POSTED vouchers can be printed.'], 422);
        }

        $voucher->logAuditAction($voucher->lastAuditedAt('printed') ? 'reprinted' : 'printed');

        return self::pdfResponse(
            VoucherPdfService::generate($voucher->load(self::detailRelations())),
            $voucher->voucher_code ?? $voucher->legacy_voucher_no ?? $id,
        );
    }

    private static function pdfResponse(string $content, int|string $id): Response
    {
        return response($content, 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => "inline; filename=\"V-{$id}.pdf\"",
        ]);
    }

    /** Single source of truth for detail eager-loads. */
    public static function detailRelations(): array
    {
        return ['vendor', 'vendorInvoices', 'deductions.nature', 'accounts', 'adjustments', 'creator:id,name'];
    }

    private function headerRules(bool $isUpdate = false): array
    {
        $req = $isUpdate ? 'sometimes' : 'required';

        return [
            'date' => [$req, 'date'],
            'vendor_id' => ['nullable', 'exists:vendors,id'],
            'legacy_voucher_no' => ['nullable', 'integer'],
            'voucher_type' => ['nullable', 'string', 'max:30'],
            'voucher_code' => ['nullable', 'string', 'max:10'],
            'pay_to' => ['nullable', 'string'],
            'address' => ['nullable', 'string'],
            'particulars' => ['nullable', 'string'],
            'particulars_ext' => ['nullable', 'string'],
            'amount' => ['nullable', 'numeric'],
            'invoice_amount' => ['nullable', 'numeric'],
            'deduction_amount' => ['nullable', 'numeric'],
            'adjustment_amount' => ['nullable', 'numeric'],
            'ewt_amount' => ['nullable', 'numeric'],
            'invoice_no' => ['nullable', 'string'],
            'po_no' => ['nullable', 'string'],
            'check_amount' => ['nullable', 'numeric'],
            'check_no' => ['nullable', 'string', 'max:50'],
            'check_date' => ['nullable', 'date'],
            'check_bank' => ['nullable', 'string'],
            'prepared_by' => ['nullable', 'string'],
            'checked_by' => ['nullable', 'string'],
            'approved_by' => ['nullable', 'string'],
            'received_by' => ['nullable', 'string'],
            'project_id' => ['nullable', 'string', 'max:10'],
            'project_name' => ['nullable', 'string'],
            'is_expense' => ['nullable', 'string', 'max:1'],
            'has_ewt' => ['nullable', 'string', 'max:1'],
            'is_prepaid' => ['nullable', 'string', 'max:1'],
        ];
    }

    private function validateLines(Request $request): void
    {
        $request->validate([
            'deductions' => ['sometimes', 'array'],
            'deductions.*.id' => ['nullable', 'integer'],
            'deductions.*.nature_id' => ['nullable', 'exists:deduction_natures,id'],
            'deductions.*.entry_ref' => ['nullable', 'string', 'max:20'],
            'deductions.*.remarks' => ['nullable', 'string'],
            'deductions.*.amount' => ['nullable', 'numeric'],
            'accounts' => ['sometimes', 'array'],
            'accounts.*.id' => ['nullable', 'integer'],
            'accounts.*.account_code' => ['nullable', 'string', 'max:30'],
            'accounts.*.particulars' => ['nullable', 'string'],
            'accounts.*.debit' => ['nullable', 'numeric'],
            'accounts.*.credit' => ['nullable', 'numeric'],
            'accounts.*.remarks' => ['nullable', 'string'],
            'adjustments' => ['sometimes', 'array'],
            'adjustments.*.id' => ['nullable', 'integer'],
            'adjustments.*.nature_id' => ['nullable', 'exists:deduction_natures,id'],
            'adjustments.*.entry_ref' => ['nullable', 'string', 'max:20'],
            'adjustments.*.remarks' => ['nullable', 'string'],
            'adjustments.*.amount' => ['nullable', 'numeric'],
            'invoices' => ['sometimes', 'array'],
            'invoices.*.id' => ['nullable', 'integer'],
            'invoices.*.vendor_id' => ['nullable', 'exists:vendors,id'],
            'invoices.*.invoice_no' => ['nullable', 'string', 'max:255'],
            'invoices.*.invoice_date' => ['nullable', 'date'],
            'invoices.*.due_date' => ['nullable', 'date'],
            'invoices.*.term_code' => ['nullable', 'string', 'max:30'],
            'invoices.*.amount' => ['nullable', 'numeric'],
            'invoices.*.discount' => ['nullable', 'numeric'],
            'invoices.*.discrepancy' => ['nullable', 'numeric'],
            'invoices.*.net_amount' => ['nullable', 'numeric'],
            'invoices.*.is_ewt' => ['nullable', 'string', 'max:1'],
            'invoices.*.is_manual' => ['nullable', 'string', 'max:1'],
            'invoices.*.ewt_amount' => ['nullable', 'numeric'],
        ]);
    }

    /**
     * Audit history for a voucher — creator + timestamps + the status-change
     * event trail (posted/cancelled/unposted), fetched lazily by the detail page.
     * Status transitions are logged explicitly because doc_status_id is excluded
     * from the automatic update audit.
     */
    public function auditTrails(int $id): JsonResponse
    {
        $voucher = Voucher::findOrFail($id);
        $voucher->load('creator:id,name');

        $events = $voucher->auditTrails()
            ->with('user:id,name')
            ->get(['id', 'user_id', 'action', 'old_values', 'new_values', 'metadata', 'created_at', 'auditable_type', 'auditable_id'])
            ->sortByDesc(fn ($e) => [$e->created_at->getTimestamp(), $e->id])
            ->values();

        return response()->json([
            'creator' => $voucher->creator,
            'created_at' => $voucher->created_at,
            'updated_at' => $voucher->updated_at,
            'events' => $events,
        ]);
    }

    /** Diff/upsert whichever line collections the request supplied. */
    private function syncVoucherLines(Voucher $voucher, Request $request): void
    {
        if ($request->has('deductions')) {
            [$rows, $ids] = $this->mapNatureLines($request->input('deductions', []));
            $this->upsertLines($voucher->deductions(), $rows, $ids, fn ($a) => ($a['nature_id'] ?? '').'|'.($a['entry_ref'] ?? ''));
        }
        if ($request->has('accounts')) {
            [$rows, $ids] = $this->mapAccountLines($request->input('accounts', []));
            $this->upsertLines($voucher->accounts(), $rows, $ids, fn ($a) => (string) ($a['account_code'] ?? ''));
        }
        if ($request->has('adjustments')) {
            [$rows, $ids] = $this->mapNatureLines($request->input('adjustments', []));
            $this->upsertLines($voucher->adjustments(), $rows, $ids, fn ($a) => ($a['nature_id'] ?? '').'|'.($a['entry_ref'] ?? ''));
        }
        if ($request->has('invoices')) {
            [$rows, $ids] = $this->mapInvoiceLines($request->input('invoices', []), $voucher);
            $this->upsertLines($voucher->vendorInvoices(), $rows, $ids, fn ($a) => (string) ($a['invoice_no'] ?? ''));
        }
    }

    /**
     * Map the invoices-tab payload (legacy dw_2). vendor_id defaults to the
     * voucher's vendor (legacy of_rowsfill stamps it). EWT is recomputed from
     * net_amount by VoucherComputeService after the sync.
     *
     * @return array{0: array<int, array<string, mixed>>, 1: array<int, int|null>}
     */
    private function mapInvoiceLines(array $lines, Voucher $voucher): array
    {
        $rows = [];
        $ids = [];
        foreach ($lines as $line) {
            $rows[] = [
                'vendor_id' => $line['vendor_id'] ?? $voucher->vendor_id,
                'invoice_no' => $line['invoice_no'] ?? null,
                'invoice_date' => $line['invoice_date'] ?? null,
                'due_date' => $line['due_date'] ?? null,
                'term_code' => $line['term_code'] ?? null,
                'amount' => $line['amount'] ?? null,
                'discount' => $line['discount'] ?? null,
                'discrepancy' => $line['discrepancy'] ?? null,
                'net_amount' => $line['net_amount'] ?? null,
                'is_ewt' => $line['is_ewt'] ?? null,
                'is_manual' => $line['is_manual'] ?? null,
                'ewt_amount' => $line['ewt_amount'] ?? null,
            ];
            $ids[] = $line['id'] ?? null;
        }

        return [$rows, $ids];
    }

    /** @return array{0: array<int, array<string, mixed>>, 1: array<int, int|null>} */
    private function mapNatureLines(array $lines): array
    {
        $rows = [];
        $ids = [];
        foreach ($lines as $line) {
            $rows[] = [
                'nature_id' => $line['nature_id'] ?? null,
                'trans_date' => $line['trans_date'] ?? null,
                'entry_date' => $line['entry_date'] ?? null,
                'entry_ref' => $line['entry_ref'] ?? null,
                'remarks' => $line['remarks'] ?? null,
                'amount' => $line['amount'] ?? null,
            ];
            $ids[] = $line['id'] ?? null;
        }

        return [$rows, $ids];
    }

    /** @return array{0: array<int, array<string, mixed>>, 1: array<int, int|null>} */
    private function mapAccountLines(array $lines): array
    {
        $rows = [];
        $ids = [];
        foreach ($lines as $line) {
            $rows[] = [
                'account_code' => $line['account_code'] ?? null,
                'trans_date' => $line['trans_date'] ?? null,
                'entry_date' => $line['entry_date'] ?? null,
                'entry_ref' => $line['entry_ref'] ?? null,
                'particulars' => $line['particulars'] ?? null,
                'debit' => $line['debit'] ?? null,
                'credit' => $line['credit'] ?? null,
                'remarks' => $line['remarks'] ?? null,
            ];
            $ids[] = $line['id'] ?? null;
        }

        return [$rows, $ids];
    }
}
