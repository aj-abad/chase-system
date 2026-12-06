<?php

namespace App\Services;

use App\Models\CashierSwitching;
use App\Models\Customer;
use App\Models\PaymentRemittance;
use App\Models\PaymentRemittanceItem;
use Illuminate\Support\Collection;

/**
 * Check switching (legacy UpdateTableSwitching / TPRX029).
 *
 * A customer takes back a cheque that is already sitting on a remittance slip —
 * usually because it would bounce — and hands over cash or a replacement
 * cheque. The switch is a cash-management record, not an AR event: the
 * collection already happened, only the instrument changes.
 *
 * Everything here exists to answer one question the cashier cannot answer from
 * memory: is this cheque number actually withdrawable? Legacy asked it with two
 * refusals, and both are reproduced verbatim in {@see validateWithdrawal()}.
 */
class CashierSwitchingService
{
    /**
     * Open remittance slips holding cheques for a customer — legacy's
     * [Open RS] lookup. "Open" means posted but not yet banked: once the slip
     * is on a deposit its cheques are with the bank and cannot be swapped at
     * the counter.
     */
    public static function openRemittanceSlips(?int $customerId, ?string $search = null): Collection
    {
        $customerCode = $customerId ? Customer::whereKey($customerId)->value('code') : null;

        $slips = PaymentRemittance::query()
            ->withStatus('POSTED')
            ->where('deposit_tag', false)
            ->whereHas('items', function ($q) use ($customerCode, $search) {
                $q->whereNotNull('check_no');
                if ($customerCode !== null) {
                    $q->where('customer_code', $customerCode);
                }
                if ($search) {
                    $q->where('check_no', 'ilike', "%{$search}%");
                }
            })
            ->with(['salesman:id,name,code', 'items' => function ($q) use ($customerCode) {
                $q->whereNotNull('check_no');
                if ($customerCode !== null) {
                    $q->where('customer_code', $customerCode);
                }
            }])
            ->orderByDesc('pr_date')
            ->orderByDesc('id')
            ->limit(100)
            ->get();

        // Present the cheque lines, not the slips: the cashier is looking for a
        // cheque number and needs to see which slip it sits on.
        return $slips->flatMap(fn ($rs) => $rs->items->map(fn ($line) => [
            'remittance_id' => $rs->id,
            'pr_date' => $rs->pr_date?->toDateString(),
            'salesman_name' => $rs->salesman->name ?? $rs->salesman_name,
            'line_id' => $line->id,
            'check_no' => $line->check_no,
            'check_date' => $line->check_date?->toDateString(),
            'bank' => $line->bank,
            'amount' => (float) $line->amount,
            'customer_code' => $line->customer_code,
            'company' => $line->company,
        ]))->values();
    }

    /**
     * Legacy's two refusals on the withdrawn cheque, in its order. Returns the
     * message, or null when the cheque can be switched.
     *
     * @param  int|null  $excludeId  the switching being edited (its own record
     *                               must not count as a prior withdrawal)
     */
    public static function validateWithdrawal(?int $customerId, ?string $checkNo, ?int $excludeId = null): ?string
    {
        $checkNo = trim((string) $checkNo);
        if ($checkNo === '') {
            return null;
        }

        if (! $customerId) {
            return 'Please select a customer, or use Open RS to pick the cheque.';
        }

        $priorDocNo = CashierSwitching::query()
            ->where('withdrawn_check_no', $checkNo)
            ->whereNull('cancelled_reason')
            ->when($excludeId, fn ($q) => $q->whereKeyNot($excludeId))
            ->value('id');

        if ($priorDocNo) {
            return "Invalid check no. — check already withdrawn in SW Doc.No. {$priorDocNo}.";
        }

        $customerCode = Customer::whereKey($customerId)->value('code');
        $onSlip = PaymentRemittanceItem::query()
            ->where('check_no', $checkNo)
            ->where('customer_code', $customerCode)
            ->whereHas('paymentRemittance', fn ($q) => $q->whereNull('cancelled_reason'))
            ->exists();

        if (! $onSlip) {
            return 'Invalid check no. — check does not exist in an RS for this customer.';
        }

        return null;
    }

    /**
     * The cheque line a withdrawal refers to, for the client to prefill bank /
     * date / amount from rather than have the cashier retype them.
     */
    public static function findOnSlip(?int $customerId, ?string $checkNo): ?array
    {
        $checkNo = trim((string) $checkNo);
        if ($checkNo === '' || ! $customerId) {
            return null;
        }

        $customerCode = Customer::whereKey($customerId)->value('code');

        $line = PaymentRemittanceItem::query()
            ->where('check_no', $checkNo)
            ->where('customer_code', $customerCode)
            ->whereHas('paymentRemittance', fn ($q) => $q->whereNull('cancelled_reason'))
            ->orderByDesc('id')
            ->first();

        return $line ? [
            'remittance_id' => $line->payment_remittance_id,
            'check_no' => $line->check_no,
            'check_date' => $line->check_date?->toDateString(),
            'bank' => $line->bank,
            'amount' => (float) $line->amount,
            'company' => $line->company,
        ] : null;
    }
}
