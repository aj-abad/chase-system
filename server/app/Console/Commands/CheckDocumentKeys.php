<?php

namespace App\Console\Commands;

use App\Services\DocumentKeyIntegrity;
use Illuminate\Console\Command;

/**
 * Guard against new documents reusing legacy numbers: every sequenced table
 * must have its primary key, no duplicate ids, and a sequence past MAX(id).
 * Fails (exit 1) while any table is unhealthy, so it can gate ETL runs,
 * restores and deploys.
 */
class CheckDocumentKeys extends Command
{
    protected $signature = 'db:check-keys
        {--fix : Advance lagging id sequences and restore missing primary keys}';

    protected $description = 'Check every table\'s id key: primary key present, no duplicate ids, sequence past MAX(id)';

    public function handle(): int
    {
        $unhealthy = $this->unhealthy();

        if ($unhealthy !== [] && $this->option('fix')) {
            foreach ($unhealthy as $state) {
                // A primary key cannot be added over duplicates and the sequence
                // alone does not separate them; the database must be rebuilt.
                if ($state['dup_ids'] > 0) {
                    continue;
                }
                if (! $state['has_pk']) {
                    DocumentKeyIntegrity::addPrimaryKey($state['table']);
                    $this->line("Restored primary key on {$state['table']}");
                }
                if ($state['next_id'] <= ($state['max_id'] ?? 0)) {
                    DocumentKeyIntegrity::syncSequence($state['table']);
                    $this->line("Advanced id sequence on {$state['table']}");
                }
            }
            $unhealthy = $this->unhealthy();
        }

        if ($unhealthy === []) {
            $this->info('All id keys are healthy.');

            return self::SUCCESS;
        }

        $this->error(count($unhealthy).' table(s) have an unhealthy id key:');
        $this->table(
            ['table', 'primary key', 'duplicate ids', 'max id', 'next id'],
            array_map(fn ($s) => [
                $s['table'], $s['has_pk'] ? 'yes' : 'MISSING', $s['dup_ids'], $s['max_id'] ?? '-', $s['next_id'],
            ], $unhealthy),
        );

        if (array_filter($unhealthy, fn ($s) => $s['dup_ids'] > 0)) {
            $this->warn('Duplicate ids mean the database was loaded without its keys. Restore from a complete archive with pg_restore or rebuild with etl:all --fresh.');
        } elseif (! $this->option('fix')) {
            $this->warn('Run again with --fix to restore primary keys and advance sequences.');
        }

        return self::FAILURE;
    }

    /** @return list<array{table: string, has_pk: bool, dup_ids: int, max_id: ?int, next_id: int, healthy: bool}> */
    private function unhealthy(): array
    {
        return array_values(array_filter(
            array_map(DocumentKeyIntegrity::inspect(...), DocumentKeyIntegrity::sequencedTables()),
            fn (array $state) => ! $state['healthy'],
        ));
    }
}
