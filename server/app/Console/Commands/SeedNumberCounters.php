<?php

namespace App\Console\Commands;

use App\Models\NumberCounter;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

/**
 * Seed AP number counters from migrated legacy maxima. Idempotent and safe to
 * re-run: each counter is raised to GREATEST(current, legacy max), never lowered,
 * so it won't claw back numbers the app has already issued.
 *
 * Run AFTER the ETL has loaded vouchers/journals (the table-create migration
 * inserts the counter rows at 0). Credit-note numbering is seeded separately via
 * `sites.max_credit_no` during ETL, so it is not handled here.
 */
class SeedNumberCounters extends Command
{
    protected $signature = 'counters:seed';

    protected $description = 'Seed AP number counters from migrated legacy maxima (run after ETL).';

    public function handle(): int
    {
        $voucherNoMax = (int) (DB::table('vouchers')->max('legacy_voucher_no') ?? 0);
        $journalNoMax = (int) (DB::table('journals')->max('legacy_journal_no') ?? 0);
        $dummyMax = (int) (DB::table('journal_lines')->max('legacy_dummy') ?? 0);
        [$expenseMax, $vendorMax] = $this->perTypeMaxima();

        $this->bump('ap:voucher_no', $voucherNoMax);
        $this->bump('ap:journal_no', $journalNoMax);
        $this->bump('ap:dummy', $dummyMax);
        $this->bump('ap:voucher:expense', $expenseMax, 'E-');
        $this->bump('ap:voucher:vendor', $vendorMax, 'S-');

        $this->table(
            ['key', 'prefix', 'current_value'],
            NumberCounter::orderBy('key')->get(['key', 'prefix', 'current_value'])
                ->map(fn ($c) => [$c->key, $c->prefix, $c->current_value])->all()
        );

        return self::SUCCESS;
    }

    /**
     * Parse the per-type display series out of `voucher_code` (e.g. `E-711`,
     * `S-10334`). The legacy `expense/vendor_voucher_no_max` columns were not
     * migrated, so the maxima are recovered from the codes themselves.
     *
     * @return array{0: int, 1: int} [expenseMax, vendorMax]
     */
    private function perTypeMaxima(): array
    {
        $expenseMax = 0;
        $vendorMax = 0;

        DB::table('vouchers')
            ->whereNotNull('voucher_code')
            ->select('voucher_code', 'is_expense')
            ->orderBy('id')
            ->cursor()
            ->each(function ($row) use (&$expenseMax, &$vendorMax) {
                if (! preg_match('/-(\d+)$/', $row->voucher_code, $m)) {
                    return;
                }
                $seq = (int) $m[1];
                if ($row->is_expense === 'Y') {
                    $expenseMax = max($expenseMax, $seq);
                } else {
                    $vendorMax = max($vendorMax, $seq);
                }
            });

        return [$expenseMax, $vendorMax];
    }

    private function bump(string $key, int $legacyMax, ?string $prefix = null): void
    {
        $now = now();
        DB::table('number_counters')->upsert([
            ['key' => $key, 'prefix' => $prefix, 'current_value' => $legacyMax, 'created_at' => $now, 'updated_at' => $now],
        ], ['key'], [
            'current_value' => DB::raw('GREATEST(number_counters.current_value, EXCLUDED.current_value)'),
            'prefix' => DB::raw('COALESCE(number_counters.prefix, EXCLUDED.prefix)'),
            'updated_at',
        ]);
    }
}
