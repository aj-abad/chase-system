<?php

namespace App\Services\Reports\Builders;

use App\Models\DocStatus;
use App\Services\Reports\Builders\Concerns\PagesReportRows;
use Illuminate\Support\Facades\DB;

/**
 * Customer statement of account — the printable/exportable report form of the
 * customer-ledger screen (CustomerController@ledger): POSTED sales-invoice
 * charges + payments unioned with credit-memo credits, oldest-first with a
 * running balance carried atop the opening balance (the balance as of the day
 * before the period start). Requires a single customer; empty until one is
 * picked.
 */
class StatementOfAccountBuilder implements ReportBuilder
{
    use PagesReportRows;

    public function build(array $definition, array $filters): array
    {
        $raw = $filters['customer_id'] ?? null;
        $customerId = is_array($raw) ? ($raw[0] ?? null) : $raw;
        if (! $customerId) {
            return ['rows' => collect(), 'meta' => ['note' => 'Select a customer to view their statement of account.']];
        }
        $customerId = (int) $customerId;

        [$start, $end] = $filters['period'] ?? [null, null];
        $from = $start?->toDateString();
        $to = $end?->toDateString();
        $posted = DocStatus::idFor('POSTED');

        // Opening balance = running balance as of the day before `from` (0 with no `from`).
        $opening = 0.0;
        if ($from) {
            $siBefore = (float) DB::table('sales_invoices')
                ->where('customer_id', $customerId)->where('doc_status_id', $posted)->whereNull('deleted_at')
                ->whereRaw('COALESCE(si_date, doc_date) < ?', [$from])
                ->selectRaw('COALESCE(SUM(si_amount), 0) - COALESCE(SUM(pay_amount), 0) AS bal')->value('bal');
            $cmBefore = (float) DB::table('credit_memos')
                ->where('customer_id', $customerId)->where('doc_status_id', $posted)->whereNull('deleted_at')
                ->whereRaw('cm_date < ?', [$from])
                ->selectRaw('COALESCE(SUM(cm_amount), 0) AS c')->value('c');
            $opening = $siBefore - $cmBefore;
        }
        $openingLiteral = number_format($opening, 4, '.', '');

        $charges = DB::table('sales_invoices')
            ->where('customer_id', $customerId)->where('doc_status_id', $posted)->whereNull('deleted_at')
            ->when($from, fn ($q) => $q->whereRaw('COALESCE(si_date, doc_date) >= ?', [$from]))
            ->when($to, fn ($q) => $q->whereRaw('COALESCE(si_date, doc_date) <= ?', [$to]))
            ->selectRaw(
                "id AS src_id, 'SI' AS src, COALESCE(NULLIF(si_number, 0), id)::text AS doc_no, "
                ."COALESCE(si_date, doc_date) AS txn_date, 'SALES INVOICE' AS type, "
                .'COALESCE(si_amount, 0) AS charge, COALESCE(pay_amount, 0) AS payment, 0::numeric AS credit'
            );

        $credits = DB::table('credit_memos')
            ->where('customer_id', $customerId)->where('doc_status_id', $posted)->whereNull('deleted_at')
            ->when($from, fn ($q) => $q->whereRaw('cm_date >= ?', [$from]))
            ->when($to, fn ($q) => $q->whereRaw('cm_date <= ?', [$to]))
            ->selectRaw(
                "id AS src_id, 'CM' AS src, COALESCE(NULLIF(id, 0), id)::text AS doc_no, "
                ."cm_date AS txn_date, 'CREDIT MEMO' AS type, "
                .'0::numeric AS charge, 0::numeric AS payment, COALESCE(cm_amount, 0) AS credit'
            );

        $union = $charges->unionAll($credits);
        $withBalance = DB::query()->fromSub($union, 'l')->selectRaw(
            'l.doc_no, l.txn_date, l.type, l.charge, l.payment, l.credit, '
            ."({$openingLiteral} + SUM(l.charge - l.payment - l.credit) "
            .'OVER (ORDER BY l.txn_date ASC, l.src ASC, l.src_id ASC)) AS balance'
        );

        $ledger = DB::query()->fromSub($withBalance, 'led')
            ->orderBy('txn_date')->orderBy('balance');

        $paged = $this->pageRows($ledger, $definition, $filters, $this->rowCap($filters, $definition['params'] ?? [], 2000));

        $name = DB::table('customers')->where('id', $customerId)->value('name');
        $note = "Statement for {$name}".($from ? " — {$from} to {$to}" : '').'. Opening balance: '.number_format($opening, 2);

        return ['rows' => $paged['rows'], 'meta' => $paged['meta'] + ['note' => $note]];
    }
}
