<?php

namespace App\Services;

use App\Models\ChartAccount;
use App\Models\DocStatus;
use App\Models\Journal;
use App\Models\JournalLine;
use App\Models\User;
use App\Models\Voucher;
use Illuminate\Support\Facades\DB;

/**
 * Accounts-payable posting & GL reversal — faithful port of legacy `ap.exe`
 * (w_voucher_form → of_post, cb_cancel, f_journal_entry).
 *
 * Posting writes a balanced GL entry: one `journals` header + one `journal_lines`
 * row per GL distribution line, maintaining the per-account running balance on
 * `chart_accounts` by the account's normal side (Dr/Cr). Cancel/unpost write a
 * contra entry (debit/credit swapped) rather than deleting the original, so the
 * audit trail is preserved. Everything runs in a single DB::transaction().
 */
class VoucherPostService
{
    /** Post an OPEN voucher: balance-guard, number, GL journal, status flips. */
    public static function post(Voucher $voucher, ?int $userId = null): Voucher
    {
        return DB::transaction(function () use ($voucher, $userId) {
            $voucher = Voucher::lockForUpdate()->findOrFail($voucher->id);

            if ($voucher->doc_status_name !== 'OPEN') {
                throw new \RuntimeException('Only OPEN vouchers can be posted.');
            }

            $voucher->load(['accounts', 'deductions', 'adjustments', 'vendorInvoices']);

            // Balance guard on the GL distribution (legacy dw_5): need ≥1 line and
            // equal, strictly-positive debit and credit totals.
            if ($voucher->accounts->isEmpty()) {
                throw new \RuntimeException('No account entered.');
            }
            $debit = round((float) $voucher->accounts->sum('debit'), 2);
            $credit = round((float) $voucher->accounts->sum('credit'), 2);
            if ($debit <= 0 || $credit <= 0 || $debit !== $credit) {
                throw new \RuntimeException('Out of Balance!');
            }

            // Non-CASH disbursement requires check details (legacy of_post guard).
            if (strtoupper((string) $voucher->check_bank) !== 'CASH') {
                if (empty($voucher->check_no) || empty($voucher->check_date) || (float) $voucher->check_amount <= 0) {
                    throw new \RuntimeException('Check Bank Entries are required for a non-CASH voucher.');
                }
            }

            // Assign the voucher number if it reached post without one (normally
            // stamped at create); the per-type series follows is_expense.
            if (empty($voucher->legacy_voucher_no)) {
                $assigned = VoucherNumberService::next($voucher->is_expense === 'Y' ? 'EXPENSE' : 'SUPPLIER');
                $voucher->legacy_voucher_no = $assigned['voucher_no'];
                if (empty($voucher->voucher_code)) {
                    $voucher->voucher_code = $assigned['voucher_code'];
                }
            }

            VoucherComputeService::recompute($voucher);

            // Allocate the GL journal number and write header + lines.
            $journalNo = self::nextJournalNumber();
            $postedBy = self::userName($userId, $voucher->posted_by);

            $journal = Journal::create([
                'voucher_id' => $voucher->id,
                'source' => 'app',
                'legacy_journal_no' => $journalNo,
                'date' => now()->toDateString(),
                'time' => now()->format('H:i:s'),
                'posted_by' => $postedBy,
                'transaction_type' => 'Regular Expense',
                'particulars' => $voucher->particulars,
            ]);

            foreach ($voucher->accounts as $line) {
                self::writeJournalLine($journal, $line->account_code, (float) $line->credit, (float) $line->debit, $voucher->particulars, $journalNo, false);
            }

            $voucher->journal_no = $journalNo;
            $voucher->vouch_status = 'A';
            $voucher->date_posted = now()->toDateString();
            $voucher->posted_by = $postedBy;
            $voucher->doc_status_id = DocStatus::idFor('POSTED');
            $voucher->updated_by = $userId;
            $voucher->save();

            $voucher->logAuditAction('posted', ['doc_status' => 'OPEN'], ['doc_status' => 'POSTED', 'journal_no' => $journalNo]);

            return $voucher;
        });
    }

    /** Cancel: reverse the GL (if posted), zero the amount, flag CANCELLED. */
    public static function cancel(Voucher $voucher, string $reason, ?int $userId = null): Voucher
    {
        return DB::transaction(function () use ($voucher, $reason, $userId) {
            $voucher = Voucher::lockForUpdate()->findOrFail($voucher->id);

            if ($voucher->doc_status_name === 'CANCELLED') {
                throw new \RuntimeException('Voucher is already cancelled.');
            }

            $from = $voucher->doc_status_name;

            if ($from === 'POSTED') {
                self::writeReversingJournal($voucher, $userId);
            }

            $voucher->vouch_status = 'C';
            $voucher->amount = 0;
            $voucher->date_cancelled = now()->toDateString();
            $voucher->cancelled_reason = $reason;
            $voucher->doc_status_id = DocStatus::idFor('CANCELLED');
            $voucher->updated_by = $userId;
            $voucher->save();

            $voucher->logAuditAction('cancelled', ['doc_status' => $from], ['doc_status' => 'CANCELLED'], ['reason' => $reason, 'gl_reversed' => $from === 'POSTED']);

            return $voucher;
        });
    }

    /** Unpost: reverse the GL and return the voucher to an editable OPEN draft. */
    public static function unpost(Voucher $voucher, string $reason, ?int $userId = null): Voucher
    {
        return DB::transaction(function () use ($voucher, $reason, $userId) {
            $voucher = Voucher::lockForUpdate()->findOrFail($voucher->id);

            if ($voucher->doc_status_name !== 'POSTED') {
                throw new \RuntimeException('Only POSTED vouchers can be unposted.');
            }

            self::writeReversingJournal($voucher, $userId);

            $voucher->vouch_status = null;
            $voucher->doc_status_id = DocStatus::idFor('OPEN');
            $voucher->unposted_reason = $reason;
            $voucher->updated_by = $userId;
            $voucher->save();

            $voucher->logAuditAction('unposted', ['doc_status' => 'POSTED'], ['doc_status' => 'OPEN'], ['reason' => $reason]);

            return $voucher;
        });
    }

    /**
     * Write the contra GL entry for a posted voucher: a new journal whose lines
     * swap each distribution's debit/credit, with parenthesised particulars.
     */
    private static function writeReversingJournal(Voucher $voucher, ?int $userId): void
    {
        $voucher->loadMissing('accounts');
        if ($voucher->accounts->isEmpty()) {
            return;
        }

        $journalNo = self::nextJournalNumber();
        $particulars = '('.$voucher->particulars.')';

        $journal = Journal::create([
            'voucher_id' => $voucher->id,
            'source' => 'app',
            'legacy_journal_no' => $journalNo,
            'date' => now()->toDateString(),
            'time' => now()->format('H:i:s'),
            'posted_by' => self::userName($userId, $voucher->posted_by),
            'transaction_type' => 'Regular Expense',
            'particulars' => $particulars,
        ]);

        foreach ($voucher->accounts as $line) {
            // reverse=true swaps debit/credit internally → contra of the original.
            self::writeJournalLine($journal, $line->account_code, (float) $line->credit, (float) $line->debit, $particulars, $journalNo, true);
        }
    }

    /** Continue the journal and journal-line series after imported entries. */
    private static function nextJournalNumber(): int
    {
        $journalNo = NumberCounterService::next('ap:journal_no', (int) DB::table('journals')->max('legacy_journal_no'));
        NumberCounterService::advanceTo('ap:dummy', (int) DB::table('journal_lines')->max('legacy_dummy'));

        return $journalNo;
    }

    /**
     * One GL line + running balance — port of f_journal_entry(account, credit,
     * debit, particulars, journal_no, reverse). Locks the chart account, updates
     * its normal-side balance and ledger count, and inserts the detail line.
     */
    private static function writeJournalLine(Journal $journal, ?string $accountCode, float $credit, float $debit, ?string $particulars, int $journalNo, bool $reverse): void
    {
        if ($reverse) {
            [$credit, $debit] = [$debit, $credit];
        }

        $account = ChartAccount::where('account_code', $accountCode)->lockForUpdate()->first();
        if (! $account) {
            throw new \RuntimeException("Unknown GL account [{$accountCode}].");
        }

        $balance = (float) ($account->balance ?? 0);
        if ($account->status === 'Dr') {
            $balance += $debit - $credit;
        } elseif ($account->status === 'Cr') {
            $balance += $credit - $debit;
        }

        $account->balance = $balance;
        $account->ledger_count = (int) ($account->ledger_count ?? 0) + 1;
        $account->save();

        JournalLine::create([
            'journal_id' => $journal->id,
            'legacy_journal_no' => $journalNo,
            'account_code' => $accountCode,
            'account_description' => $account->account_description,
            'particulars' => $particulars,
            'debit' => $debit,
            'credit' => $credit,
            'balance' => $balance,
            'legacy_dummy' => NumberCounterService::next('ap:dummy'),
            'date' => now()->toDateString(),
        ]);
    }

    private static function userName(?int $userId, ?string $fallback): ?string
    {
        if ($userId && $user = User::find($userId)) {
            return $user->name;
        }

        return $fallback;
    }
}
