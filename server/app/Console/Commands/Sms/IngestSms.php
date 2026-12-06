<?php

namespace App\Console\Commands\Sms;

use App\Services\Sms\SmsIngestionService;
use App\Services\Sms\SqliteSmsSource;
use Illuminate\Console\Command;

/**
 * One ingestion pass over a SQLite SMS source (mock today, real-phone export
 * later — same schema). Resumes from the persisted cursor, so it is safe to
 * run on a schedule. Sales orders land OPEN for biller review.
 *
 *   php artisan sms:ingest --db=storage/app/sms/mock.db
 */
class IngestSms extends Command
{
    protected $signature = 'sms:ingest
        {--db=storage/app/sms/mock.db : Path to the Android-sms SQLite source}
        {--source=sqlite-mock : Source name persisted on staged rows}
        {--batch=500 : Max messages pulled per pass}';

    protected $description = 'Pull SMS orders from a SQLite source, stage, parse, validate, and build OPEN order slips';

    public function handle(SmsIngestionService $service): int
    {
        $path = (string) $this->option('db');
        if (! str_starts_with($path, '/')) {
            $path = base_path($path);
        }
        if (! is_file($path)) {
            $this->error("SMS source not found: {$path}");

            return self::FAILURE;
        }

        $source = new SqliteSmsSource($path, (string) $this->option('source'));
        $tally = $service->ingest($source, (int) $this->option('batch'));

        if ($tally === []) {
            $this->info('No new messages to process.');

            return self::SUCCESS;
        }

        $this->info('Processed this pass:');
        $this->table(
            ['outcome', 'count'],
            collect($tally)->map(fn ($n, $status) => [$status, $n])->values()->all(),
        );

        return self::SUCCESS;
    }
}
