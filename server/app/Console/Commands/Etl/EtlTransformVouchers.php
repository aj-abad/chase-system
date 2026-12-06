<?php

namespace App\Console\Commands\Etl;

use App\Models\DocStatus;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

/**
 * Transform cn-db accounts-payable staging (acc.* schema, loaded by
 * etl:run-payables) into the canonical vendors / deduction_natures / vouchers
 * / voucher_* tables. Idempotent — truncates and rebuilds from staging.
 */
class EtlTransformVouchers extends Command
{
    protected $signature = 'etl:transform-vouchers {--fresh : Accepted for etl:all parity; transform is idempotent}';

    protected $description = 'Transform cn-db AP staging (acc.*) into canonical vouchers + lines';

    public function handle(): int
    {
        ini_set('memory_limit', '-1');
        DB::connection()->disableQueryLog();

        $postedId = DocStatus::idFor('POSTED');
        $openId = DocStatus::idFor('OPEN');
        $now = now();

        $this->info('Truncating canonical AP tables…');
        DB::statement('TRUNCATE voucher_deductions, voucher_accounts, voucher_adjustments, vouchers, vendors, deduction_natures RESTART IDENTITY CASCADE');

        // ── Vendors ──
        $this->info('Vendors…');
        DB::table('acc.vendor')->orderBy('vendor_id')->chunk(1000, function ($rows) use ($now) {
            $batch = [];
            foreach ($rows as $r) {
                $batch[] = [
                    'legacy_vendor_id' => $r->vendor_id,
                    'vendor_code' => $this->t($r->vendor_code),
                    'name' => $this->t($r->name),
                    'contact_person' => $this->t($r->contact_person),
                    'address' => $this->t($r->address),
                    'phone' => $this->t($r->phone),
                    'fax' => $this->t($r->fax),
                    'email' => $this->t($r->email),
                    'url' => $this->t($r->url),
                    'tin_no' => $this->t($r->tin_no),
                    'term_code' => $this->t($r->term_code),
                    'alt_name' => $this->t($r->alt_name),
                    'remarks' => $this->t($r->remarks),
                    'created_at' => $now, 'updated_at' => $now,
                ];
            }
            DB::table('vendors')->insert($batch);
        });
        $vendorMap = DB::table('vendors')->pluck('id', 'legacy_vendor_id')->all();

        // ── Deduction natures (preserve legacy ids) ──
        $this->info('Deduction natures…');
        $natures = DB::table('acc.nature')->get()->map(fn ($r) => [
            'id' => $r->nature_id,
            'code' => $this->t($r->nature_name),
            'created_at' => $now, 'updated_at' => $now,
        ])->all();
        if ($natures) {
            DB::table('deduction_natures')->insert($natures);
        }
        $natureSet = DB::table('deduction_natures')->pluck('id')->flip()->all();

        // ── Vouchers ──
        $this->info('Vouchers…');
        DB::table('acc.voucher')->orderBy('voucher_no')->chunk(1000, function ($rows) use ($vendorMap, $postedId, $openId, $now) {
            $batch = [];
            foreach ($rows as $r) {
                $posted = in_array(strtoupper(trim((string) $r->is_posted)), ['Y', '1', 'T', 'TRUE', 'YES'], true);
                $batch[] = [
                    'doc_status_id' => $posted ? $postedId : $openId,
                    'legacy_voucher_no' => $r->voucher_no,
                    'vendor_id' => $vendorMap[$r->vendor_id] ?? null,
                    'legacy_vendor_id' => $r->vendor_id,
                    'date' => $r->date,
                    'time' => $r->time,
                    'voucher_type' => $this->t($r->voucher_type),
                    'voucher_code' => $this->t($r->voucher_code),
                    'particulars' => $this->t($r->particulars),
                    'particulars_ext' => $this->t($r->particulars_ext),
                    'pay_to' => $this->t($r->pay_to),
                    'address' => $this->t($r->address),
                    'amount' => $r->amount,
                    'invoice_amount' => $r->invoice_amount,
                    'deduction_amount' => $r->deduction_amount,
                    'adjustment_amount' => $r->adjustment_amount,
                    'ewt_amount' => $r->ewt_amount,
                    'invoice_no' => $this->t($r->invoice_no),
                    'po_no' => $this->t($r->po_no),
                    'journal_no' => $r->journal_no,
                    'check_amount' => $r->check_amount,
                    'check_no' => $this->t($r->check_no),
                    'check_date' => $r->check_date,
                    'check_bank' => $this->t($r->check_bank),
                    'prepared_by' => $this->t($r->prepared_by),
                    'checked_by' => $this->t($r->checked_by),
                    'approved_by' => $this->t($r->approved_by),
                    'received_by' => $this->t($r->received_by),
                    'requested_by' => $this->t($r->requested_by),
                    'project_id' => $this->t($r->project_id),
                    'project_name' => $this->t($r->project_name),
                    'expense_id' => $this->t($r->expense_id),
                    'is_expense' => $this->t($r->is_expense),
                    'has_ewt' => $this->t($r->has_ewt),
                    'is_prepaid' => $this->t($r->is_prepaid),
                    'vouch_status' => $this->t($r->vouch_status),
                    'date_posted' => $r->date_posted,
                    'posted_by' => $this->t($r->posted_by),
                    'created_at' => $now, 'updated_at' => $now,
                ];
            }
            DB::table('vouchers')->insert($batch);
        });
        $voucherMap = DB::table('vouchers')->pluck('id', 'legacy_voucher_no')->all();
        $this->info('  '.count($voucherMap).' vouchers');

        // ── Line tables ──
        $this->transformLines('acc.vouch_deduct', 'voucher_deductions', $voucherMap, $now, fn ($r) => [
            'legacy_entry_id' => $r->entry_id,
            'nature_id' => isset($natureSet[$r->nature_id]) ? $r->nature_id : null,
            'trans_date' => $r->trans_date,
            'entry_date' => $r->entry_date,
            'entry_ref' => $this->t($r->entry_ref),
            'remarks' => $this->t($r->remarks),
            'amount' => $r->amount,
        ]);

        $this->transformLines('acc.vouch_account', 'voucher_accounts', $voucherMap, $now, fn ($r) => [
            'legacy_entry_id' => $r->entry_id,
            'account_code' => $this->t($r->account_id),
            'trans_date' => $r->trans_date,
            'entry_date' => $r->entry_date,
            'entry_ref' => $this->t($r->entry_ref),
            'particulars' => $this->t($r->particulars),
            'debit' => $r->debit,
            'credit' => $r->credit,
            'remarks' => $this->t($r->remarks),
        ]);

        $this->transformLines('acc.vouch_adjust', 'voucher_adjustments', $voucherMap, $now, fn ($r) => [
            'legacy_entry_id' => $r->entry_id,
            'nature_id' => isset($natureSet[$r->nature_id]) ? $r->nature_id : null,
            'trans_date' => $r->trans_date,
            'entry_date' => $r->entry_date,
            'entry_ref' => $this->t($r->entry_ref),
            'remarks' => $this->t($r->remarks),
            'amount' => $r->amount,
        ]);

        $this->info('Done.');

        return self::SUCCESS;
    }

    /**
     * Chunk-copy a staging line table into its canonical target, remapping the
     * legacy voucher_no to the new voucher id. Orphan lines (no parent voucher)
     * are skipped and counted.
     */
    private function transformLines(string $staging, string $target, array $voucherMap, $now, callable $map): void
    {
        $this->info("{$target}…");
        $skipped = 0;
        DB::table($staging)->orderBy('entry_id')->chunk(2000, function ($rows) use ($target, $voucherMap, $now, $map, &$skipped) {
            $batch = [];
            foreach ($rows as $r) {
                $vid = $voucherMap[$r->voucher_no] ?? null;
                if ($vid === null) {
                    $skipped++;

                    continue;
                }
                $batch[] = ['voucher_id' => $vid] + $map($r) + ['created_at' => $now, 'updated_at' => $now];
            }
            if ($batch) {
                DB::table($target)->insert($batch);
            }
        });
        if ($skipped) {
            $this->warn("  {$skipped} {$staging} rows skipped (no parent voucher)");
        }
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
