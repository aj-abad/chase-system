<?php

namespace App\Console\Commands\Etl;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

/**
 * Transform cn-db AP staging (acc.* schema) into the canonical AP-ledger tables:
 * acc_banks, acc_companies, invoice_terms, ap_deductions, chart_accounts,
 * payees, vendor_invoices, delivery_entries, delivery_infos, journals,
 * journal_lines. Idempotent. Run AFTER etl:transform-vouchers (needs the
 * vendors + vouchers id maps).
 */
class EtlTransformApLedger extends Command
{
    protected $signature = 'etl:transform-ap-ledger {--fresh : Accepted for etl:all parity; transform is idempotent}';

    protected $description = 'Transform cn-db AP staging (acc.*) into canonical AP-ledger tables';

    private $now;

    public function handle(): int
    {
        ini_set('memory_limit', '-1');
        DB::connection()->disableQueryLog();
        $this->now = now();

        $this->info('Truncating canonical AP-ledger tables…');
        DB::statement('TRUNCATE journal_lines, journals, delivery_infos, delivery_entries, vendor_invoices, payees, chart_accounts, ap_deductions, invoice_terms, acc_companies, acc_banks RESTART IDENTITY CASCADE');

        $vendorMap = DB::table('vendors')->pluck('id', 'legacy_vendor_id')->all();
        $voucherMap = DB::table('vouchers')->pluck('id', 'legacy_voucher_no')->all();

        // ── Lookups ──
        $this->copy('acc.bank', 'acc_banks', ['bank_name'], fn ($r) => ['bank_name' => $this->t($r->bank_name)]);
        $this->copy('acc.company', 'acc_companies', ['company_id'], fn ($r) => [
            'legacy_company_id' => $r->company_id, 'company_code' => $this->t($r->company_code), 'company_name' => $this->t($r->company_name),
        ]);
        $companyMap = DB::table('acc_companies')->pluck('id', 'legacy_company_id')->all();
        $this->copy('acc.invoice_term', 'invoice_terms', ['term_code'], fn ($r) => ['term_code' => $this->t($r->term_code), 'term_desc' => $this->t($r->term_desc)]);
        $this->copy('acc.deduction', 'ap_deductions', ['deduction_name'], fn ($r) => ['name' => $this->t($r->deduction_name)]);
        $this->copy('acc.chart', 'chart_accounts', ['account_id'], fn ($r) => [
            'account_code' => $this->t($r->account_id), 'account_description' => $this->t($r->account_description),
            'account_title' => $this->t($r->account_title), 'account_type' => $this->t($r->account_type),
            'subsidized' => $this->t($r->subsidized), 'status' => $this->t($r->status), 'debit' => $r->debit, 'credit' => $r->credit,
            'balance' => $r->balance, 'ledger_count' => $r->ledger_count, 'has_source' => $this->t($r->has_source),
            'is_bank' => $this->t($r->bank), 'expense_type' => $this->t($r->expense_type), 'header' => $this->t($r->header), 'sub_header' => $this->t($r->sub_header),
        ]);

        // ── Payees (vendor link) ──
        $this->copy('acc.pay_to', 'payees', ['pay_to'], fn ($r) => [
            'name' => $this->t($r->pay_to), 'is_vendor' => $this->t($r->vendor),
            'vendor_id' => $vendorMap[$r->vendor_id] ?? null, 'legacy_vendor_id' => $r->vendor_id,
            'address' => $this->t($r->address), 'phone_1' => $this->t($r->phone1), 'phone_2' => $this->t($r->phone2),
            'email' => $this->t($r->email_add), 'location' => $this->t($r->location),
        ]);

        // ── Vendor invoices (vendor + voucher + company) ──
        $this->copy('acc.invoice', 'vendor_invoices', ['invoice_id'], fn ($r) => [
            'legacy_invoice_id' => $r->invoice_id, 'vendor_id' => $vendorMap[$r->vendor_id] ?? null, 'legacy_vendor_id' => $r->vendor_id,
            'voucher_id' => $voucherMap[$r->voucher_no] ?? null, 'legacy_voucher_no' => $r->voucher_no,
            'company_id' => $companyMap[$r->company_id] ?? null, 'legacy_company_id' => $r->company_id,
            'invoice_no' => $this->t($r->invoice_no), 'parent_invoice_no' => $this->t($r->parent_invoice), 'term_code' => $this->t($r->term_code),
            'is_paid' => $this->t($r->is_paid), 'trans_date' => $r->trans_date, 'invoice_date' => $r->invoice_date,
            'accounting_date' => $r->accounting_date, 'due_date' => $r->due_date, 'amount' => $r->amount, 'discount' => $r->discount,
            'discrepancy' => $r->discrepancy, 'net_amount' => $r->net_amount, 'ewt_amount' => $r->ewt_amount,
            'is_ewt' => $this->t($r->is_ewt), 'is_manual' => $this->t($r->is_manual), 'is_recon' => $this->t($r->is_recon),
        ]);

        // ── Deliveries ──
        $this->copy('acc.delivery_entry', 'delivery_entries', ['entry_id'], fn ($r) => [
            'legacy_entry_id' => $r->entry_id, 'vendor_id' => $vendorMap[$r->vendor_id] ?? null, 'legacy_vendor_id' => $r->vendor_id,
            'user_id' => $this->t($r->user_id), 'receiving_no' => $this->t($r->receiving_no), 'delivery_status' => $this->t($r->delivery_status),
            'term_code' => $this->t($r->term_code), 'is_prepaid' => $this->t($r->is_prepaid),
            'delivery_date' => $r->delivery_date, 'trans_date' => $r->trans_date, 'due_date' => $r->due_date,
        ]);
        $entryMap = DB::table('delivery_entries')->pluck('id', 'legacy_entry_id')->all();
        $this->copy('acc.delivery_info', 'delivery_infos', ['info_id'], fn ($r) => [
            'legacy_info_id' => $r->info_id, 'delivery_entry_id' => $entryMap[$r->entry_id] ?? null, 'legacy_entry_id' => $r->entry_id,
            'vendor_id' => $vendorMap[$r->vendor_id] ?? null, 'legacy_vendor_id' => $r->vendor_id,
            'company_id' => $companyMap[$r->company_id] ?? null, 'legacy_company_id' => $r->company_id,
            'invoice_no' => $this->t($r->invoice_no), 'term_code' => $this->t($r->term_code), 'is_paid' => $this->t($r->is_paid),
            'is_prepaid' => $this->t($r->is_prepaid), 'date_paid' => $r->date_paid, 'invoice_date' => $r->invoice_date,
            'due_date' => $r->due_date, 'amount' => $r->amount,
        ]);

        // ── GL journals ──
        $this->copy('acc.journal', 'journals', ['journal_no'], fn ($r) => [
            'legacy_journal_no' => $r->journal_no, 'date' => $r->date, 'time' => $r->time, 'posted_by' => $this->t($r->posted_by),
            'particulars' => $this->t($r->particulars), 'transaction_type' => $this->t($r->transaction_type),
        ]);
        $journalMap = DB::table('journals')->pluck('id', 'legacy_journal_no')->all();
        $this->copy('acc.journal_many', 'journal_lines', ['journal_no', 'account_id', 'dummy'], fn ($r) => [
            'journal_id' => $journalMap[$r->journal_no] ?? null, 'legacy_journal_no' => $r->journal_no, 'account_code' => $this->t($r->account_id),
            'account_description' => $this->t($r->account_description), 'particulars' => $this->t($r->particulars),
            'debit' => $r->debit, 'credit' => $r->credit, 'balance' => $r->balance, 'legacy_dummy' => $r->dummy, 'date' => $r->date,
        ]);

        $this->info('Done.');

        return self::SUCCESS;
    }

    private function copy(string $staging, string $target, array $orderBy, callable $map): void
    {
        $n = 0;
        $q = DB::table($staging);
        foreach ($orderBy as $o) {
            $q->orderBy($o);
        }
        $q->chunk(2000, function ($rows) use ($target, $map, &$n) {
            $batch = [];
            foreach ($rows as $r) {
                $batch[] = $map($r) + ['created_at' => $this->now, 'updated_at' => $this->now];
            }
            if ($batch) {
                DB::table($target)->insert($batch);
            }
            $n += count($batch);
        });
        $this->info("  {$target}: {$n}");
    }

    private function t($v): ?string
    {
        if ($v === null) {
            return null;
        }
        $v = trim((string) $v);

        return $v === '' ? null : $v;
    }
}
