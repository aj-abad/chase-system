<?php

namespace App\Services;

use App\Models\ArPayment;
use App\Models\ArPaymentItem;
use App\Models\Cheque;
use App\Models\ChequeApplication;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * Cheque assignment on an AR collection — legacy ASSIGNCHECK / ASSIGNCHECKMTO1 /
 * xAssignCheck1toM / SAVECHECKASSIGN (ARP002/005/009/011/016) over ARPCHK.
 *
 * The port had reduced a cheque to two flat columns on the collection line
 * (`check_no`, `check_amount`), which can only express "one cheque, one
 * invoice". Real collections are not shaped that way: a customer hands over one
 * large cheque covering six invoices (1-to-many), or six small cheques covering
 * one (many-to-1). Both are ordinary, and neither fits a flat pair.
 *
 * The assignment therefore lives in `cheque_applications` — the cheque↔SI
 * many-to-many that already existed for the cheque register — now also tagged
 * with the collection line it was made on. The flat columns are kept in step so
 * nothing downstream (posting, the ARP printout, the daily summary) has to know
 * the assignment table exists.
 */
class ArChequeAssignmentService
{
    /**
     * The Select Check browse (ARP015): posted cheques that still have an
     * unassigned balance. Scoped to the customers on this collection by
     * default — a cheque from another customer is almost always a mis-pick.
     *
     * @return Collection<int, array<string, mixed>>
     */
    public static function assignable(ArPayment $payment, bool $anyCustomer = false, ?string $search = null): Collection
    {
        $customerCodes = $payment->items->pluck('customer_code')->filter()->unique()->values();

        $cheques = Cheque::query()
            ->with('customer:id,name,code')
            ->withStatus('POSTED')
            ->whereIn('status', ['ON_HAND', 'DEPOSITED'])
            ->whereNull('bounced_date')
            ->when(! $anyCustomer && $customerCodes->isNotEmpty(), fn ($q) => $q->whereHas(
                'customer',
                fn ($c) => $c->whereIn('code', $customerCodes),
            ))
            ->when($search, fn ($q) => $q->where('cheque_no', 'ilike', "%{$search}%"))
            ->orderBy('received_date')
            ->orderBy('cheque_no')
            ->limit(200)
            ->get();

        // `applied_amount` is the denormalized total across every payment; what
        // this collection can still take is the face value less that, plus back
        // whatever this collection itself already holds.
        $ownAssignments = self::assignmentsFor($payment)
            ->groupBy('cheque_id')
            ->map(fn ($rows) => (float) $rows->sum('amount'));

        return $cheques->map(function (Cheque $cheque) use ($ownAssignments) {
            $mine = (float) ($ownAssignments[$cheque->id] ?? 0);
            $applied = (float) $cheque->applied_amount;

            return [
                'id' => $cheque->id,
                'cheque_no' => $cheque->cheque_no,
                'bank' => $cheque->bank,
                'cheque_date' => $cheque->cheque_date?->toDateString(),
                'maturity_date' => $cheque->maturity_date?->toDateString(),
                'cheque_type' => $cheque->cheque_type,
                'status' => $cheque->status,
                'customer_id' => $cheque->customer_id,
                'customer_name' => $cheque->customer->name ?? null,
                'amount' => (float) $cheque->amount,
                'applied_amount' => $applied,
                'assigned_here' => round($mine, 2),
                'available' => round((float) $cheque->amount - $applied + $mine, 2),
            ];
        })->filter(fn ($row) => $row['available'] > 0 || $row['assigned_here'] > 0)->values();
    }

    /** Every assignment currently held by this collection's lines. */
    public static function assignmentsFor(ArPayment $payment): Collection
    {
        return ChequeApplication::query()
            ->whereIn('ar_payment_item_id', $payment->items->pluck('id'))
            ->get();
    }

    /**
     * SAVECHECKASSIGN — full-replace this collection's assignments.
     *
     * @param  list<array{cheque_id: int, ar_payment_item_id: int, amount: float}>  $assignments
     *
     * @throws \RuntimeException on any of the legacy refusals
     */
    public static function save(ArPayment $payment, array $assignments, ?int $userId = null): ArPayment
    {
        $payment->loadMissing('items');
        $lines = $payment->items->keyBy('id');

        $normalized = [];
        foreach ($assignments as $row) {
            $amount = round((float) ($row['amount'] ?? 0), 2);
            if ($amount <= 0) {
                continue;
            }
            $lineId = (int) ($row['ar_payment_item_id'] ?? 0);
            if (! $lines->has($lineId)) {
                throw new \RuntimeException("Line {$lineId} does not belong to this AR payment.");
            }
            $normalized[] = [
                'cheque_id' => (int) $row['cheque_id'],
                'ar_payment_item_id' => $lineId,
                'amount' => $amount,
            ];
        }

        self::guard($payment, $normalized, $lines);

        return DB::transaction(function () use ($payment, $normalized, $lines, $userId) {
            $touchedCheques = ChequeApplication::whereIn('ar_payment_item_id', $lines->keys())
                ->pluck('cheque_id')
                ->all();

            ChequeApplication::whereIn('ar_payment_item_id', $lines->keys())->delete();

            foreach ($normalized as $row) {
                $line = $lines[$row['ar_payment_item_id']];
                ChequeApplication::create([
                    'cheque_id' => $row['cheque_id'],
                    'ar_payment_item_id' => $line->id,
                    'sales_invoice_id' => $line->sales_invoice_id,
                    'si_number' => $line->si_number,
                    'amount' => $row['amount'],
                ]);
            }

            self::syncLines($lines, $normalized);
            self::syncChequeTotals(array_unique([...$touchedCheques, ...array_column($normalized, 'cheque_id')]));
            self::recalcHeader($payment);

            $payment->logAuditAction('cheque-assigned', [], [], [
                'assignments' => count($normalized),
                'total' => round(array_sum(array_column($normalized, 'amount')), 2),
            ]);

            // Changing which cheques settle the collection changes the very
            // thing a verifier signed off on, so the sign-off is voided.
            $payment->forceFill([
                'updated_by' => $userId,
                'verified_at' => null,
                'verified_by_id' => null,
            ])->saveQuietly();

            return $payment->fresh()->load('items');
        });
    }

    /**
     * @param  list<array{cheque_id: int, ar_payment_item_id: int, amount: float}>  $rows
     * @param  Collection<int, ArPaymentItem>  $lines
     */
    private static function guard(ArPayment $payment, array $rows, Collection $lines): void
    {
        if (! in_array($payment->status, ArPayment::EDITABLE_STATUSES, true)) {
            throw new \RuntimeException('Only an unposted AR payment can have its cheque assignment changed.');
        }

        $perCheque = [];
        $perLine = [];
        foreach ($rows as $row) {
            $perCheque[$row['cheque_id']] = ($perCheque[$row['cheque_id']] ?? 0) + $row['amount'];
            $perLine[$row['ar_payment_item_id']] = ($perLine[$row['ar_payment_item_id']] ?? 0) + $row['amount'];
        }

        $cheques = Cheque::whereIn('id', array_keys($perCheque))->get()->keyBy('id');

        foreach ($perCheque as $chequeId => $assigned) {
            $cheque = $cheques->get($chequeId);
            if (! $cheque) {
                throw new \RuntimeException("Cheque {$chequeId} not found.");
            }
            if ($cheque->doc_status_name !== 'POSTED') {
                throw new \RuntimeException("Cheque {$cheque->cheque_no} is not posted — it cannot be assigned.");
            }
            if ($cheque->bounced_date !== null) {
                throw new \RuntimeException("Cheque {$cheque->cheque_no} has bounced — it cannot be assigned.");
            }

            // Capacity is the face value less what OTHER collections already
            // hold; this payment's own prior rows are about to be replaced.
            $heldElsewhere = (float) ChequeApplication::where('cheque_id', $chequeId)
                ->whereNotIn('ar_payment_item_id', $lines->keys())
                ->sum('amount');
            $capacity = round((float) $cheque->amount - $heldElsewhere, 2);

            if (round($assigned, 2) > $capacity + 0.01) {
                throw new \RuntimeException(
                    "Cheque {$cheque->cheque_no}: assigned ".round($assigned, 2).' exceeds its available '.max(0, $capacity).'.',
                );
            }
        }

        foreach ($perLine as $lineId => $assigned) {
            $line = $lines[$lineId];
            $ceiling = round((float) $line->gross_amount, 2);
            // Cash / CM / CN already settle part of the line; cheques can only
            // take what is left, or the line would be over-settled.
            $other = round((float) $line->cash_amount + (float) $line->cm_amount + (float) $line->cn_amount, 2);
            if (round($assigned + $other, 2) > $ceiling + 0.01) {
                throw new \RuntimeException(
                    "Invoice {$line->si_number}: cheques ".round($assigned, 2)." plus other tenders {$other} exceed the balance {$ceiling}.",
                );
            }
        }
    }

    /**
     * Keep the flat line columns in step with the assignment table: the sum
     * lands in `check_amount`, and `check_no` shows the single cheque when
     * there is exactly one (legacy's own display rule) or the count when there
     * are several.
     *
     * @param  Collection<int, ArPaymentItem>  $lines
     * @param  list<array{cheque_id: int, ar_payment_item_id: int, amount: float}>  $rows
     */
    private static function syncLines(Collection $lines, array $rows): void
    {
        $byLine = [];
        foreach ($rows as $row) {
            $byLine[$row['ar_payment_item_id']][] = $row;
        }

        $chequeNos = Cheque::whereIn('id', array_column($rows, 'cheque_id'))->pluck('cheque_no', 'id');

        foreach ($lines as $line) {
            $assigned = $byLine[$line->id] ?? [];
            $total = round(array_sum(array_column($assigned, 'amount')), 2);
            $ids = array_values(array_unique(array_column($assigned, 'cheque_id')));

            $outstanding = max(0, round(
                (float) $line->gross_amount - (float) $line->cash_amount - $total
                - (float) $line->cm_amount - (float) $line->cn_amount,
                2,
            ));

            $line->update([
                'check_amount' => $total,
                'check_no' => match (count($ids)) {
                    0 => null,
                    1 => $chequeNos[$ids[0]] ?? null,
                    default => count($ids).' CHEQUES',
                },
                // `balance` and `partial_amount` are the same figure written to
                // two columns at capture; keep both in step or the line
                // contradicts itself after a reassignment.
                'partial_amount' => $outstanding,
                'balance' => $outstanding,
            ]);
        }
    }

    /**
     * Roll the line changes up to the header. The collection's totals are
     * denormalized (they drive the ARP printout, the offset reconciliation and
     * the daily summary), so a reassignment that moves money between cheques
     * has to move them too or the document contradicts its own lines.
     */
    private static function recalcHeader(ArPayment $payment): void
    {
        $lines = $payment->items()->get();

        $payCash = round((float) $lines->sum('cash_amount'), 2);
        $payCheck = round((float) $lines->sum('check_amount'), 2);
        $payCm = round((float) $lines->sum('cm_amount'), 2);
        $payCn = round((float) $lines->sum('cn_amount'), 2);
        $amountPaid = round($payCash + $payCheck + $payCm + $payCn, 2);
        $amountArl = round((float) $lines->sum('gross_amount'), 2);

        $payment->forceFill([
            'pay_cash' => $payCash,
            'pay_check' => $payCheck,
            'pay_cm' => $payCm,
            'pay_cn' => $payCn,
            'amount_paid' => $amountPaid,
            'amount_ar' => round($amountArl - $amountPaid, 2),
            'paid_count' => $lines->filter(fn ($l) => (float) $l->partial_amount <= 0)->count(),
            'check_count' => $lines->filter(fn ($l) => (float) $l->check_amount > 0)->count(),
            'offset_cash' => round((float) $payment->rs_cash - $payCash, 2),
            'offset_check' => round((float) $payment->rs_check - $payCheck, 2),
            'offset_total' => round((float) $payment->amount_rs - $amountPaid, 2),
        ])->saveQuietly();
    }

    /** Recompute the denormalized `applied_amount` on every cheque we touched. */
    private static function syncChequeTotals(array $chequeIds): void
    {
        foreach ($chequeIds as $chequeId) {
            $total = (float) ChequeApplication::where('cheque_id', $chequeId)->sum('amount');
            Cheque::whereKey($chequeId)->update(['applied_amount' => round($total, 2)]);
        }
    }
}
