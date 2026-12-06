<?php

namespace App\Console\Commands\Etl\CreditNotes;

use App\Console\Commands\Etl\Support\PostgresSqlRunner;
use App\Console\Commands\Etl\Support\SybaseSqlConverter;
use Illuminate\Console\Command;

class RunCreditNotesSql extends Command
{
    protected $signature = 'etl:run-credit-notes
        {--sql= : Path to the converted Postgres SQL (defaults to inventory_full.sql.postgres.sql)}
        {--parse : Re-run the parser before executing}
        {--connection=pgsql : Database connection to execute against}
        {--strict : Abort on the first failing statement (default: continue and log)}
        {--error-log= : Path to write failed statements (defaults to <sql>.errors.log)}';

    protected $description = 'Execute the converted CreditNotes SQL against Postgres. Pass --parse to regenerate the converted file first.';

    public function handle(): int
    {
        ini_set('memory_limit', '-1');

        $source = __DIR__.'/inventory_full.sql';
        $sql = $this->option('sql') ?: $source.'.postgres.sql';

        if ($this->option('parse') || ! is_file($sql)) {
            if (! is_file($source)) {
                $this->error("Source dump not found: {$source}");

                return self::FAILURE;
            }
            $this->info('Parsing source dump…');
            $converter = new SybaseSqlConverter;
            $stats = $converter->convert($source, $sql);
            $this->info("Parsed: {$stats['kept']} kept, {$stats['skipped']} dropped.");
        }

        $errorLog = $this->option('error-log') ?: $sql.'.errors.log';

        return (new PostgresSqlRunner)->run(
            $sql,
            $this,
            $this->option('connection'),
            (bool) $this->option('strict'),
            $errorLog
        );
    }
}
