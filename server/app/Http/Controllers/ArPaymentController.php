<?php

namespace App\Http\Controllers;

use App\Models\ArLedger;
use App\Models\ArPayment;
use App\Models\PaymentRemittance;
use App\Services\ArChequeAssignmentService;
use App\Services\ArPaymentPdfService;
use App\Services\ArPaymentPostService;
use App\Services\ArPaymentUnpostService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\DB;

class ArPaymentController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $query = ArPayment::query();

        if ($search = $request->input('search')) {
            $query->where(function ($q) use ($search) {
                $q->where('id', 'like', "%{$search}%")
                    ->orWhere('collector_code', 'like', "%{$search}%")
                    ->orWhere('ao_code', 'like', "%{$search}%");
            });
        }

        if ($request->filled('status')) {
            $statuses = explode(',', $request->input('status'));
            $query->where(function ($q) use ($statuses) {
                foreach ($statuses as $status) {
                    $q->orWhere(function ($sub) use ($status) {
                        match ($status) {
                            'OPEN' => $sub->unposted()->whereNull('cancelled_reason')->whereNull('verified_at'),
                            'VERIFIED' => $sub->unposted()->whereNull('cancelled_reason')->whereNotNull('verified_at'),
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
        if ($request->filled('ao_code')) {
            $query->where('ao_code', $request->input('ao_code'));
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

        $sortableColumns = [
            'id', 'doc_date', 'amount_arl', 'amount_rs', 'amount_paid', 'amount_ar', 'offset_total',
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
        $arp = ArPayment::with(['items.chequeApplications', 'arLedger', 'remittance', 'verifier:id,name'])
            ->findOrFail($id);

        return response()->json($arp);
    }

    public function store(Request $request): JsonResponse
    {
        $request->validate([
            'doc_date' => ['required', 'date'],
            'delivery_date' => ['nullable', 'date'],
            'ar_ledger_id' => ['required', 'integer', 'exists:ar_ledgers,id'],
            'remittance_id' => ['nullable', 'integer', 'exists:payment_remittances,id'],
            'collector_code' => ['required', 'string', 'max:15'],
            'ao_code' => ['nullable', 'string', 'max:15'],
            'lines' => ['required', 'array', 'min:1'],
            'lines.*.si_no' => ['required', 'string', 'max:20'],
            'lines.*.customer_code' => ['required', 'string', 'max:15'],
            'lines.*.company' => ['nullable', 'string', 'max:50'],
            'lines.*.ar_type' => ['nullable', 'string', 'max:1'],
            'lines.*.gross_amount' => ['required', 'numeric'],
            'lines.*.cash_amount' => ['nullable', 'numeric', 'min:0'],
            'lines.*.check_amount' => ['nullable', 'numeric', 'min:0'],
            'lines.*.cm_amount' => ['nullable', 'numeric', 'min:0'],
            'lines.*.cn_amount' => ['nullable', 'numeric', 'min:0'],
            'lines.*.check_no' => ['nullable', 'string', 'max:20'],
        ]);

        $userId = $request->user()?->id;

        // Validate ARL is POSTED
        $arl = ArLedger::findOrFail($request->input('ar_ledger_id'));
        if ($arl->status !== 'POSTED') {
            return response()->json(['message' => 'AR Ledger must be POSTED.'], 422);
        }

        // Validate RS is POSTED (if provided)
        if ($request->filled('remittance_id')) {
            $rs = PaymentRemittance::findOrFail($request->input('remittance_id'));
            if ($rs->doc_status_name !== 'POSTED') {
                return response()->json(['message' => 'Remittance slip must be POSTED.'], 422);
            }
        }

        // Validate lines
        $lines = $request->input('lines');
        foreach ($lines as $i => $line) {
            $totalPaid = ($line['cash_amount'] ?? 0)
                + ($line['check_amount'] ?? 0)
                + ($line['cm_amount'] ?? 0)
                + ($line['cn_amount'] ?? 0);

            if ($totalPaid <= 0) {
                return response()->json([
                    'message' => "Line {$i}: total payment must be greater than 0.",
                ], 422);
            }

            // Settlement (cash + check + CM + CN) cannot exceed the invoice
            // balance owed on the line. CM/CN are settlement amounts that land
            // in the invoice's pay_amount (legacy TSI1.PAYAMT), so the same
            // ceiling applies as for cash/check.
            $gross = (float) ($line['gross_amount'] ?? 0);
            if ($totalPaid > $gross + 0.01) {
                $paid = round($totalPaid, 2);

                return response()->json([
                    'message' => "Line {$i}: total payment ({$paid}) exceeds the invoice balance ({$gross}).",
                ], 422);
            }

            if (($line['check_amount'] ?? 0) > 0 && empty($line['check_no'])) {
                return response()->json([
                    'message' => "Line {$i}: check_no is required when check_amount > 0.",
                ], 422);
            }
        }

        // Reject duplicate cheque numbers within this payment (one physical
        // cheque cannot settle two lines of the same collection).
        $checkNos = array_filter(array_map(fn ($l) => trim((string) ($l['check_no'] ?? '')), $lines));
        if (count($checkNos) !== count(array_unique($checkNos))) {
            $dups = array_values(array_unique(array_diff_assoc($checkNos, array_unique($checkNos))));

            return response()->json([
                'message' => 'Duplicate cheque number in this payment: '.implode(', ', $dups),
            ], 422);
        }

        $arp = DB::transaction(function () use ($request, $lines, $arl, $userId) {
            // Calculate totals from lines
            $amountArl = 0;
            $amountPaid = 0;
            $payCash = 0;
            $payCheck = 0;
            $payCm = 0;
            $payCn = 0;
            $countPaid = 0;
            $countChecks = 0;

            $lineRecords = [];
            foreach ($lines as $line) {
                $cash = (float) ($line['cash_amount'] ?? 0);
                $check = (float) ($line['check_amount'] ?? 0);
                $cm = (float) ($line['cm_amount'] ?? 0);
                $cn = (float) ($line['cn_amount'] ?? 0);
                $gross = (float) ($line['gross_amount'] ?? 0);
                $totalLinePaid = $cash + $check + $cm + $cn;
                $partial = $gross - $totalLinePaid;

                $amountArl += $gross;
                $amountPaid += $totalLinePaid;
                $payCash += $cash;
                $payCheck += $check;
                $payCm += $cm;
                $payCn += $cn;

                if ($partial <= 0) {
                    $countPaid++;
                }
                if ($check > 0) {
                    $countChecks++;
                }

                $lineRecords[] = [
                    'si_number' => $line['si_no'],
                    'customer_code' => $line['customer_code'],
                    'company' => $line['company'] ?? null,
                    'ar_type' => $line['ar_type'] ?? null,
                    'gross_amount' => $gross,
                    'balance' => max(0, $partial),
                    'cash_amount' => $cash,
                    'check_amount' => $check,
                    'cm_amount' => $cm,
                    'cn_amount' => $cn,
                    'partial_amount' => max(0, $partial),
                    'check_no' => $line['check_no'] ?? null,
                ];
            }

            // Get RS amounts if linked
            $rsCash = 0;
            $rsCheck = 0;
            $amountRs = 0;
            if ($request->filled('remittance_id')) {
                $rs = PaymentRemittance::find($request->input('remittance_id'));
                if ($rs) {
                    $rsCash = (float) ($rs->cash ?? 0);
                    $rsCheck = (float) ($rs->cheque ?? 0);
                    $amountRs = (float) ($rs->pr_amount ?? 0);
                }
            }

            $arp = ArPayment::create([
                'doc_date' => $request->input('doc_date'),
                'delivery_date' => $request->input('delivery_date'),
                'ar_ledger_id' => $request->input('ar_ledger_id'),
                'arl_doc' => $arl->id,
                'remittance_id' => $request->input('remittance_id'),
                'rs_doc' => $request->filled('remittance_id')
                    ? (PaymentRemittance::find($request->input('remittance_id'))?->id ?? $request->input('remittance_id'))
                    : null,
                'amount_arl' => round($amountArl, 2),
                'amount_rs' => round($amountRs, 2),
                'amount_paid' => round($amountPaid, 2),
                'amount_ar' => round($amountArl - $amountPaid, 2),
                'rs_cash' => round($rsCash, 2),
                'rs_check' => round($rsCheck, 2),
                'pay_cash' => round($payCash, 2),
                'pay_check' => round($payCheck, 2),
                'pay_cm' => round($payCm, 2),
                'pay_cn' => round($payCn, 2),
                'ar_count' => count($lines),
                'si_count' => count($lines),
                'paid_count' => $countPaid,
                'check_count' => $countChecks,
                'offset_cash' => round($rsCash - $payCash, 2),
                'offset_check' => round($rsCheck - $payCheck, 2),
                'offset_total' => round($amountRs - $amountPaid, 2),
                'collector_code' => $request->input('collector_code'),
                'ao_code' => $request->input('ao_code'),
                'created_by' => $userId,
            ]);

            foreach ($lineRecords as $record) {
                $arp->items()->create($record);
            }

            // Link ARP to ARL
            $arl->update([
                'arp_no' => $arp->id,
                'arp_date' => $request->input('doc_date'),
                'updated_by' => $userId,
            ]);

            return $arp;
        });

        return response()->json($arp->load('items'), 201);
    }

    /**
     * Verify Payment (legacy ARP001 / VERIFYMULTI) — the second pair of eyes
     * over the batch before it posts. It is a separate permission
     * (`ar-payments.verify`) so a branch can withhold it from the collector who
     * captured the payment; whether the same person may do both is a policy the
     * deployment sets by granting or not granting that bit, not something the
     * code decides.
     */
    public function verify(int $id, Request $request): JsonResponse
    {
        $arp = ArPayment::with('items')->findOrFail($id);

        if ($arp->status !== 'OPEN') {
            return response()->json(['message' => "Only an OPEN AR payment can be verified (this one is {$arp->status})."], 422);
        }

        // Verifying an empty or unbalanced collection would defeat the point:
        // the check is that the captured tenders equal what the lines claim.
        if ($arp->items->isEmpty()) {
            return response()->json(['message' => 'Nothing to verify — this payment has no lines.'], 422);
        }

        $lineTotal = round((float) $arp->items->sum(fn ($l) => (float) $l->cash_amount + (float) $l->check_amount
            + (float) $l->cm_amount + (float) $l->cn_amount), 2);
        if ($lineTotal !== round((float) $arp->amount_paid, 2)) {
            return response()->json([
                'message' => "Cannot verify: the lines total {$lineTotal} but the payment claims ".round((float) $arp->amount_paid, 2).'.',
            ], 422);
        }

        $arp->update([
            'verified_at' => now(),
            'verified_by_id' => $request->user()?->id,
            'updated_by' => $request->user()?->id,
        ]);

        $arp->logAuditAction('verified', ['status' => 'OPEN'], ['status' => 'VERIFIED']);

        return response()->json($arp->fresh()->load(['items', 'verifier:id,name']));
    }

    /** Withdraw a verification, returning the payment to OPEN for correction. */
    public function unverify(int $id, Request $request): JsonResponse
    {
        $request->validate(['reason' => ['nullable', 'string', 'max:100']]);

        $arp = ArPayment::findOrFail($id);

        if ($arp->status !== 'VERIFIED') {
            return response()->json(['message' => "Only a VERIFIED AR payment can be unverified (this one is {$arp->status})."], 422);
        }

        $arp->update([
            'verified_at' => null,
            'verified_by_id' => null,
            'updated_by' => $request->user()?->id,
        ]);

        $arp->logAuditAction('unverified', ['status' => 'VERIFIED'], ['status' => 'OPEN'],
            $request->filled('reason') ? ['reason' => $request->input('reason')] : []);

        return response()->json($arp->fresh()->load('items'));
    }

    /**
     * Select Check (legacy ARP015) — the cheque-register rows this collection
     * can still draw on, with what each has left after other collections.
     */
    public function assignableCheques(int $id, Request $request): JsonResponse
    {
        $arp = ArPayment::with('items')->findOrFail($id);

        return response()->json([
            'data' => ArChequeAssignmentService::assignable(
                $arp,
                $request->boolean('any_customer'),
                $request->input('search'),
            ),
            'assignments' => ArChequeAssignmentService::assignmentsFor($arp),
        ]);
    }

    /**
     * SAVECHECKASSIGN — full-replace the cheque assignment for this
     * collection. One payload covers both legacy screens: many cheques on one
     * invoice and one cheque across many are just different row shapes here.
     */
    public function saveChequeAssignments(int $id, Request $request): JsonResponse
    {
        $request->validate([
            'assignments' => ['present', 'array'],
            'assignments.*.cheque_id' => ['required', 'integer', 'exists:cheques,id'],
            'assignments.*.ar_payment_item_id' => ['required', 'integer', 'exists:ar_payment_items,id'],
            'assignments.*.amount' => ['required', 'numeric', 'min:0'],
        ]);

        $arp = ArPayment::with('items')->findOrFail($id);

        try {
            $arp = ArChequeAssignmentService::save($arp, $request->input('assignments'), $request->user()?->id);
        } catch (\RuntimeException $e) {
            return response()->json(['message' => $e->getMessage()], 422);
        }

        return response()->json($arp->load('items.chequeApplications'));
    }

    public function post(int $id, Request $request): JsonResponse
    {
        $arp = ArPayment::findOrFail($id);

        try {
            $arp = ArPaymentPostService::post($arp, $request->user()?->id);
        } catch (\RuntimeException $e) {
            return response()->json(['message' => $e->getMessage()], 422);
        }

        return response()->json($arp->load('items'));
    }

    public function cancel(int $id, Request $request): JsonResponse
    {
        $request->validate([
            'cancelled_reason' => ['required', 'string', 'max:30'],
        ]);

        $arp = ArPayment::findOrFail($id);

        if (! in_array($arp->status, ArPayment::EDITABLE_STATUSES, true)) {
            return response()->json(['message' => 'Only an unposted AR payment can be cancelled.'], 422);
        }

        $arp->update([
            'cancelled_reason' => $request->input('cancelled_reason'),
            'updated_by' => $request->user()?->id,
        ]);

        return response()->json($arp->fresh()->load('items'));
    }

    public function unpost(int $id, Request $request): JsonResponse
    {
        $request->validate([
            'unposted_reason' => ['nullable', 'string', 'max:100'],
        ]);

        $arp = ArPayment::findOrFail($id);

        try {
            $arp = ArPaymentUnpostService::unpost($arp, $request->input('unposted_reason'), $request->user()?->id);
        } catch (\RuntimeException $e) {
            return response()->json(['message' => $e->getMessage()], 422);
        }

        return response()->json($arp->fresh()->load('items'));
    }

    public function destroy(int $id): JsonResponse
    {
        $arp = ArPayment::findOrFail($id);

        if (! in_array($arp->status, ArPayment::EDITABLE_STATUSES, true)) {
            return response()->json(['message' => 'Only an unposted AR payment can be deleted.'], 422);
        }

        $arp->delete();

        return response()->json(null, 204);
    }

    /**
     * Render the AR-payment (collection) PDF. POSTED payments print (reprints
     * on subsequent calls); dev prints any status.
     */
    public function print(int $id, Request $request): Response|JsonResponse
    {
        $arp = ArPayment::findOrFail($id);
        $isDev = app()->environment('local', 'development');

        if ($arp->status !== 'POSTED' && ! $isDev) {
            return response()->json(['message' => 'Only POSTED AR payments can be printed.'], 422);
        }

        $arp->logAuditAction($arp->lastAuditedAt('printed') ? 'reprinted' : 'printed');

        return self::pdfResponse(
            ArPaymentPdfService::generate($arp->load(['items', 'arLedger', 'remittance'])),
            $arp->id,
        );
    }

    private static function pdfResponse(string $content, int|string $id): Response
    {
        return response($content, 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => "inline; filename=\"ARP-{$id}.pdf\"",
        ]);
    }
}
