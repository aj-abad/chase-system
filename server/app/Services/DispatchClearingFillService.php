<?php

namespace App\Services;

use App\Models\CreditMemo;
use App\Models\CreditNote;
use App\Models\DispatchClearing;
use App\Models\DispatchClearingCreditNote;
use App\Models\DispatchClearingItem;
use App\Models\PaymentRemittance;
use App\Models\WarehouseManifest;
use Illuminate\Support\Facades\DB;

/**
 * Auto-populates a dispatch clearing's reconciliation lines + header totals from
 * its released WRR and its remittance slip — the "Fill from WRR / RS" engine.
 *
 * The rules are the SME's (7-7 findings) and what 127,380 migrated clearings
 * show. Every WRR goes through the cashier on a remittance slip, even for
 * zero, so a clearing cannot be processed without one. The RS amount is the
 * only money there is to apply: it settles the dispatched invoices whole, in
 * order, until it runs out; returns-upon-delivery (credit memos) come off an
 * invoice first; whatever the RS does not cover is tagged A/R and moves to the
 * A/R list — a zero RS therefore tags every invoice. No migrated line carries a
 * partial cash figure (0 of 647,768): an invoice is settled or it is A/R.
 *
 * The header applies the RS amount itself (cash and cheque as remitted), and
 * `offset_total` carries the difference between what the settled invoices add
 * up to and what was remitted — the figure the dispatch officer argues about.
 * Which invoices carry a shortfall is the officer's call, not this engine's:
 * the fill proposes the in-order allocation and tagAr() moves it.
 *
 * NOTE: the per-SI cash-vs-cheque tender split is a remittance-internal detail
 * (RS items are cheque rows, cash is a header total) and is NOT reconstructed
 * per line — `cash_amount` is the settled amount; the header rs_cash/rs_check
 * carry the tender breakdown.
 */
class DispatchClearingFillService
{
    public static function fill(DispatchClearing $dc, ?int $userId = null): DispatchClearing
    {
        if ($dc->status !== 'OPEN') {
            throw new \RuntimeException('Only OPEN dispatch clearings can be filled.');
        }
        if (! $dc->wrr_doc) {
            throw new \RuntimeException('A WRR is required to fill a dispatch clearing.');
        }

        $wrr = WarehouseManifest::where('id', $dc->wrr_doc)
            ->with('documents')
            ->first();

        if (! $wrr) {
            throw new \RuntimeException("WRR #{$dc->wrr_doc} not found.");
        }

        $rs = self::remittanceFor($dc);

        // Credit memos applied to these invoices, summed per SI (DOCNO key).
        $siNumbers = $wrr->documents->pluck('si_number')->filter()->all();
        $cmBySi = CreditMemo::whereIn('si_number', $siNumbers)
            ->selectRaw('si_number, SUM(cm_amount) AS total')
            ->groupBy('si_number')
            ->pluck('total', 'si_number');

        return DB::transaction(function () use ($dc, $wrr, $rs, $cmBySi, $userId) {
            $dc->items()->delete();

            // What the RS remitted is all there is to apply.
            $available = round((float) $rs->cash + (float) $rs->cheque, 2);

            $rows = [];
            foreach ($wrr->documents as $doc) {
                $si = $doc->si_number;
                if (! $si) {
                    continue;
                }

                $gross = round((float) ($doc->si_amount ?: $doc->gross_amount ?: 0), 2);
                $cm = round(min((float) ($cmBySi[$si] ?? 0), $gross), 2);
                $cn = 0.0; // customer-level credit notes are operator-assigned
                $net = round($gross - $cm - $cn, 2);

                // Settled whole while the remittance covers it; otherwise A/R.
                $settled = $net <= 0.005 || $available + 0.005 >= $net;
                if ($settled) {
                    $available = round($available - $net, 2);
                }

                $rows[] = [
                    'si_number' => $si,
                    'customer_code' => $doc->customer_code,
                    'company' => $doc->company,
                    'ar_type' => $settled ? '' : '1',
                    'gross_amount' => $gross,
                    'cash_amount' => $settled ? $net : 0.0,
                    'cm_amount' => $cm,
                    'check_amount' => 0,
                    'cn_amount' => $cn,
                    'unassigned_amount' => $settled ? 0.0 : $net,
                ];
            }

            foreach ($rows as $row) {
                $dc->items()->create($row);
            }

            self::recomputeHeader($dc, collect($rows), $rs, $userId);

            return $dc->fresh()->load('items');
        });
    }

    /**
     * Move one invoice between settled and A/R — the dispatch officer's call
     * on which invoice carries a shortfall (legacy "Tag AR"). The line's cash
     * and unassigned figures follow the tag; the header re-foots.
     */
    public static function tagAr(DispatchClearing $dc, DispatchClearingItem $line, bool $ar, ?int $userId = null): DispatchClearing
    {
        if ($dc->status !== 'OPEN') {
            throw new \RuntimeException('Only OPEN dispatch clearings can be re-tagged.');
        }
        if ((int) $line->dispatch_clearing_id !== (int) $dc->id) {
            throw new \RuntimeException('That line is not on this dispatch clearing.');
        }

        $rs = self::remittanceFor($dc);

        return DB::transaction(function () use ($dc, $line, $ar, $rs, $userId) {
            $line->ar_type = $ar ? '1' : '';
            self::refootLine($line);

            $dc->logAuditAction(
                $ar ? 'tagged_ar' : 'untagged_ar',
                ['si_number' => $line->si_number, 'ar_type' => $ar ? '' : '1'],
                ['si_number' => $line->si_number, 'ar_type' => $ar ? '1' : ''],
                ['line_id' => $line->id, 'amount' => self::netOf($line)],
            );

            self::recomputeHeader($dc, $dc->items()->get(), $rs, $userId);

            return $dc->fresh()->load('items');
        });
    }

    /**
     * The customer's credit notes that can still be applied to this invoice:
     * POSTED, the invoice's customer, and with something left after what
     * other live clearings have already taken. Legacy "Select CN".
     */
    public static function applicableCreditNotes(DispatchClearingItem $line)
    {
        if (! $line->customer_code) {
            return collect();
        }

        return CreditNote::query()
            ->where('customer_code', $line->customer_code)
            ->withStatus('POSTED')
            ->orderBy('credit_date')
            ->get(['id', 'legacy_doc_no', 'credit_date', 'total_amount', 'customer_code', 'program_code'])
            ->map(function (CreditNote $cn) use ($line) {
                $applied = self::appliedOf($cn);
                $onThisLine = (float) DispatchClearingCreditNote::where('dispatch_clearing_item_id', $line->id)
                    ->where('credit_note_id', $cn->id)->value('amount');

                return [
                    'id' => $cn->id,
                    'doc_no' => $cn->legacy_doc_no,
                    'credit_date' => $cn->credit_date ? substr((string) $cn->credit_date, 0, 10) : null,
                    'program_code' => $cn->program_code,
                    'total_amount' => round((float) $cn->total_amount, 2),
                    'applied' => round($applied, 2),
                    'available' => round((float) $cn->total_amount - $applied, 2),
                    'applied_here' => round($onThisLine, 2),
                ];
            })
            ->filter(fn ($cn) => $cn['available'] > 0.005 || $cn['applied_here'] > 0.005)
            ->values();
    }

    /**
     * Apply a credit note to an invoice on the clearing (legacy "Assign CN"):
     * the CN comes off the invoice before the RS is applied, exactly like a
     * credit memo. Capped at what the CN has left and what the invoice still
     * owes; a second application to the same invoice tops up the first.
     */
    public static function applyCreditNote(DispatchClearing $dc, DispatchClearingItem $line, CreditNote $cn, ?float $amount, ?int $userId = null): DispatchClearing
    {
        if ($dc->status !== 'OPEN') {
            throw new \RuntimeException('Only OPEN dispatch clearings can apply a credit note.');
        }
        if ((int) $line->dispatch_clearing_id !== (int) $dc->id) {
            throw new \RuntimeException('That line is not on this dispatch clearing.');
        }
        if ($cn->doc_status_name !== 'POSTED') {
            throw new \RuntimeException("Credit note {$cn->legacy_doc_no} is {$cn->doc_status_name}; only a POSTED credit note can be applied.");
        }
        if (! $line->customer_code || $cn->customer_code !== $line->customer_code) {
            throw new \RuntimeException("Credit note {$cn->legacy_doc_no} belongs to another customer.");
        }

        $rs = self::remittanceFor($dc);

        return DB::transaction(function () use ($dc, $line, $cn, $amount, $rs, $userId) {
            $existing = DispatchClearingCreditNote::where('dispatch_clearing_item_id', $line->id)
                ->where('credit_note_id', $cn->id)->first();

            $available = round((float) $cn->total_amount - self::appliedOf($cn), 2);
            $remaining = self::netOf($line);
            $cap = round(min($available, $remaining), 2);
            if ($cap <= 0.005) {
                throw new \RuntimeException($available <= 0.005
                    ? "Credit note {$cn->legacy_doc_no} has nothing left to apply."
                    : 'This invoice has nothing left to apply a credit note to.');
            }

            $apply = $amount === null ? $cap : round($amount, 2);
            if ($apply <= 0 || $apply > $cap + 0.005) {
                throw new \RuntimeException("Amount must be between 0.01 and {$cap} (the lesser of the credit note's balance and the invoice's remainder).");
            }

            if ($existing) {
                $existing->update(['amount' => round((float) $existing->amount + $apply, 2)]);
            } else {
                DispatchClearingCreditNote::create([
                    'dispatch_clearing_item_id' => $line->id,
                    'credit_note_id' => $cn->id,
                    'amount' => $apply,
                    'created_by' => $userId,
                ]);
            }

            $line->cn_amount = round((float) $line->cn_amount + $apply, 2);
            self::refootLine($line);

            $dc->logAuditAction('cn_applied', [], [
                'si_number' => $line->si_number, 'credit_note' => $cn->legacy_doc_no, 'amount' => $apply,
            ], ['line_id' => $line->id, 'credit_note_id' => $cn->id]);

            self::recomputeHeader($dc, $dc->items()->get(), $rs, $userId);

            return $dc->fresh()->load('items');
        });
    }

    /** Take a credit note back off an invoice. */
    public static function unapplyCreditNote(DispatchClearing $dc, DispatchClearingCreditNote $application, ?int $userId = null): DispatchClearing
    {
        if ($dc->status !== 'OPEN') {
            throw new \RuntimeException('Only OPEN dispatch clearings can release a credit note.');
        }
        $line = $application->line;
        if (! $line || (int) $line->dispatch_clearing_id !== (int) $dc->id) {
            throw new \RuntimeException('That credit note is not applied on this dispatch clearing.');
        }

        $rs = self::remittanceFor($dc);

        return DB::transaction(function () use ($dc, $line, $application, $rs, $userId) {
            $amount = (float) $application->amount;
            $cn = $application->creditNote;
            $application->delete();

            $line->cn_amount = round(max(0, (float) $line->cn_amount - $amount), 2);
            self::refootLine($line);

            $dc->logAuditAction('cn_released', [
                'si_number' => $line->si_number, 'credit_note' => $cn?->legacy_doc_no, 'amount' => $amount,
            ], [], ['line_id' => $line->id, 'credit_note_id' => $cn?->id]);

            self::recomputeHeader($dc, $dc->items()->get(), $rs, $userId);

            return $dc->fresh()->load('items');
        });
    }

    /** What the credit note has been applied for on live clearings. */
    private static function appliedOf(CreditNote $cn): float
    {
        return (float) DispatchClearingCreditNote::where('credit_note_id', $cn->id)
            ->whereHas('line.dispatchClearing', fn ($q) => $q->whereNull('cancelled_reason'))
            ->sum('amount');
    }

    /** What the invoice still owes after the credits against it. */
    private static function netOf(DispatchClearingItem $line): float
    {
        return round((float) $line->gross_amount - (float) $line->cm_amount - (float) $line->cn_amount, 2);
    }

    /**
     * A line's cash and unassigned figures follow its tag and its credits:
     * settled means the net is cash, A/R means the net is unassigned.
     */
    private static function refootLine(DispatchClearingItem $line): void
    {
        $net = self::netOf($line);
        $ar = $line->ar_type === '1';
        $line->fill([
            'cash_amount' => $ar ? 0 : $net,
            'check_amount' => 0,
            'unassigned_amount' => $ar ? $net : 0,
        ])->save();
    }

    /**
     * The clearing's remittance slip. Required, and posted: the cashier has to
     * have processed the collection before dispatch can clear against it.
     */
    public static function remittanceFor(DispatchClearing $dc): PaymentRemittance
    {
        if (! $dc->rs_doc) {
            throw new \RuntimeException('A remittance slip is required — every WRR goes through the cashier on an RS, even for a zero amount.');
        }

        $rs = PaymentRemittance::find($dc->rs_doc);
        if (! $rs) {
            throw new \RuntimeException("Remittance slip #{$dc->rs_doc} not found.");
        }
        if ($rs->doc_status_name !== 'POSTED') {
            throw new \RuntimeException("Remittance slip #{$dc->rs_doc} is {$rs->doc_status_name}; the cashier has to post it before dispatch can clear against it.");
        }

        if ($rs->rs_type !== 'INVOICE' || (int) $rs->ref_no !== (int) $dc->wrr_doc) {
            throw new \RuntimeException('The posted invoice remittance must be linked to this WRR.');
        }

        return $rs;
    }

    /** Roll the line set + RS header into the dispatch-clearing summary. */
    private static function recomputeHeader(DispatchClearing $dc, $rows, PaymentRemittance $rs, ?int $userId): void
    {
        $arRows = $rows->where('ar_type', '1');

        $amountWrr = round($rows->sum('gross_amount'), 2);
        $amountCm = round($rows->sum('cm_amount'), 2);
        $amountCn = round($rows->sum('cn_amount'), 2);
        $amountAr = round($arRows->sum('unassigned_amount'), 2);

        // The header applies what the RS remitted, tender by tender — the RS
        // amount is the payment. The settled invoices may add up to something
        // else; that difference is the offset, as legacy carried it.
        $rsCash = round((float) $rs->cash, 2);
        $rsCheck = round((float) $rs->cheque, 2);
        $amountRs = round($rsCash + $rsCheck, 2);

        $dc->update([
            'amount_wrr' => $amountWrr,
            'amount_rs' => $amountRs,
            'amount_ar' => $amountAr,
            'amount_rcm' => 0,
            'amount_cash' => $rsCash,
            'amount_check' => $rsCheck,
            'amount_cm' => $amountCm,
            'amount_cn' => $amountCn,
            'rs_cash' => $rsCash,
            'rs_check' => $rsCheck,
            'ar_count' => $arRows->count(),
            'forced_ar_count' => 0,
            'unused_check_count' => 0,
            'offset_cash' => 0,
            'offset_check' => 0,
            'offset_total' => round($amountWrr - $amountRs - $amountAr - $amountCm - $amountCn, 2),
            'updated_by' => $userId,
        ]);
    }
}
