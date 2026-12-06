<?php

namespace App\Console\Commands\Etl\Payables;

use App\Console\Commands\Etl\Support\SybaseSqlConverter;
use Illuminate\Console\Command;

class ParsePayablesSql extends Command
{
    protected $signature = 'etl:parse-payables
        {--input= : Path to the source dump (defaults to payables.sql in this directory)}
        {--output= : Path for the converted Postgres SQL (defaults to <input>.postgres.sql)}';

    protected $description = 'Convert the Payables SQL Anywhere dump (payables.sql) into a Postgres-compatible script.';

    public function handle(): int
    {
        ini_set('memory_limit', '-1');

        $input = $this->option('input') ?: __DIR__.'/payables.sql';
        $output = $this->option('output') ?: $input.'.postgres.sql';

        if (! is_file($input)) {
            $this->error("Input file not found: {$input}");

            return self::FAILURE;
        }

        $this->info("Reading:  {$input}");
        $this->info("Writing:  {$output}");

        $total = filesize($input) ?: 1;
        $bar = $this->output->createProgressBar(100);
        $bar->start();
        $lastPct = 0;

        $converter = new SybaseSqlConverter;
        $stats = $converter->convert($input, $output, function (int $bytes, int $kept) use (&$lastPct, $total, $bar) {
            $pct = min(100, (int) floor($bytes * 100 / $total));
            if ($pct > $lastPct) {
                $bar->advance($pct - $lastPct);
                $lastPct = $pct;
            }
        });
        $bar->finish();
        $this->newLine(2);

        $this->info("Statements kept:    {$stats['kept']}");
        $this->info("Statements dropped: {$stats['skipped']}");
        $this->info('Schemas detected:   '.implode(', ', $stats['schemas']));

        return self::SUCCESS;
    }
}
