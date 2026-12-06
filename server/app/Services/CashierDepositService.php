<?php

namespace App\Services;

use App\Models\CashierDeposit;
use App\Models\Cheque;
use App\Models\PaymentRemittance;
use Illuminate\Support\Collection;

/**
 * The cashier's end-of-day banking (legacy TPRX015/024/026/027).
 *
 * A deposit is one bundle going to one depository account, and it is either
 * cash or cheques — never both. That split is the reason for most of the rules
 * here: the cash side is counted in notes and drawn from remittance slips, the
 * cheque side is a list of physical instruments drawn from the cheque register,
 * and legacy refused to mix them ("Not Allowed in Cash Deposit").
 */
class CashierDepositService
{
    /** Peso note faces the deposit tally counts, largest first (coins are separate). */
    public const DENOMINATIONS = [1000, 500, 200, 100, 50, 20, 10, 5, 1];

    /**
     * What is available to bank right now — legacy's GetOnHand (TPRX015/027).
     * Cash comes from posted, untagged remittance slips; cheques come from the
     * register (posted, on hand, not already on another deposit). Postdated
     * cheques are excluded until they mature, matching the single-cheque
     * deposit action.
     *
     * @param  array<string, mixed>  $filters  date_from, date_to, salesman_id, customer_id
     */
    public static function onHand(string $depositType, array $filters = []): Collection
    {
        return $depositType === 'Cheque'
            ? self::chequesOnHand($filters)
            : self::cashOnHand($filters);
    }

    /** @param array<string, mixed> $filters */
    private static function cashOnHand(array $filters): Collection
    {
        $q = PaymentRemittance::with('salesman:id,name,code')
            ->withStatus('POSTED')
            ->where('deposit_tag', false)
            ->where('cash', '>', 0);

        if (! empty($filters['date_from'])) {
            $q->where('pr_date', '>=', $filters['date_from']);
        }
        if (! empty($filters['date_to'])) {
            $q->where('pr_date', '<=', $filters['date_to']);
        }
        if (! empty($filters['salesman_id'])) {
            $q->whereIn('salesman_id', (array) $filters['salesman_id']);
        }

        return $q->orderBy('pr_date')->orderBy('id')->get();
    }

    /** @param array<string, mixed> $filters */
    private static function chequesOnHand(array $filters): Collection
    {
        $q = Cheque::with('customer:id,name,code')
            ->withStatus('POSTED')
            ->where('status', 'ON_HAND')
            ->whereNull('cashier_deposit_id')
            ->whereNull('deposited_date')
            ->whereNull('bounced_date')
            // A postdated cheque cannot be banked before it matures; a
            // current-dated one has no maturity date and is always eligible.
            ->where(fn ($w) => $w->whereNull('maturity_date')->orWhereDate('maturity_date', '<=', now()->toDateString()));

        if (! empty($filters['date_from'])) {
            $q->where('received_date', '>=', $filters['date_from']);
        }
        if (! empty($filters['date_to'])) {
            $q->where('received_date', '<=', $filters['date_to']);
        }
        if (! empty($filters['customer_id'])) {
            $q->whereIn('customer_id', (array) $filters['customer_id']);
        }

        return $q->orderBy('received_date')->orderBy('cheque_no')->get();
    }

    /** The peso value of a denomination tally (notes + coins). */
    public static function denominationSum(array $data): float
    {
        $sum = 0.0;
        foreach (self::DENOMINATIONS as $face) {
            $sum += (int) ($data["denom_{$face}"] ?? 0) * $face;
        }

        return round($sum + (float) ($data['denom_coins'] ?? 0), 2);
    }

    /** True when the payload carries any note or coin count at all. */
    public static function hasDenominations(array $data): bool
    {
        foreach (self::DENOMINATIONS as $face) {
            if ((int) ($data["denom_{$face}"] ?? 0) > 0) {
                return true;
            }
        }

        return (float) ($data['denom_coins'] ?? 0) > 0;
    }

    /**
     * Legacy's entry guards, in the order the operator would hit them.
     * Returns the message to refuse with, or null when the entry is sound.
     *
     * @param  array<string, mixed>  $data  the validated header payload
     * @param  list<int>  $chequeIds  cheques being attached
     * @param  list<int>  $remittanceIds  remittance slips being attached
     */
    public static function entryError(array $data, array $chequeIds, array $remittanceIds): ?string
    {
        $type = $data['deposit_type'] ?? 'Cash';
        $amount = round((float) ($data['amount'] ?? 0), 2);

        if ($type === 'Cash') {
            // "Not Allowed in Cash Deposit" — cheques belong to a cheque
            // deposit; a bank counts notes and instruments on separate slips.
            if ($chequeIds !== []) {
                return 'Not allowed in a Cash deposit — cheques must be banked on a Cheque deposit.';
            }
            // "Zero Cash Entry Detected!"
            if ($amount <= 0) {
                return 'Zero cash entry detected — a cash deposit must carry an amount.';
            }
            // The tally is optional (a slip can be banked without counting the
            // bundle), but once counted it has to agree with the amount.
            if (self::hasDenominations($data)) {
                $tally = self::denominationSum($data);
                if (round($tally, 2) !== $amount) {
                    return "Denomination total ({$tally}) does not equal the deposit amount ({$amount}).";
                }
            }
            if ($remittanceIds === []) {
                return 'Select at least one remittance slip to deposit.';
            }

            return null;
        }

        if ($chequeIds === [] && $remittanceIds === []) {
            return 'Select at least one cheque to deposit.';
        }

        // The slip is the bank's record of the physical bundle: the amount has
        // to be the sum of the cheques on it, not a typed figure.
        if ($chequeIds !== []) {
            $chequeTotal = round((float) Cheque::whereIn('id', $chequeIds)->sum('amount'), 2);
            if ($amount > 0 && $chequeTotal !== $amount) {
                return "Deposit amount ({$amount}) does not equal the selected cheques ({$chequeTotal}).";
            }
        }

        return null;
    }

    /** Cheques a deposit can still take: unattached, or already attached to it. */
    public static function selectableChequeIds(array $chequeIds, ?CashierDeposit $deposit = null): array
    {
        if ($chequeIds === []) {
            return [];
        }

        return Cheque::whereIn('id', $chequeIds)
            ->withStatus('POSTED')
            ->where(fn ($q) => $q->whereNull('cashier_deposit_id')
                ->when($deposit, fn ($w) => $w->orWhere('cashier_deposit_id', $deposit->id)))
            ->pluck('id')
            ->all();
    }
}
