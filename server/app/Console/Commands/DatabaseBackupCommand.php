<?php

namespace App\Console\Commands;

use App\Events\BackupStatusChanged;
use App\Services\DatabaseBackupService;
use Illuminate\Console\Command;
use Throwable;

class DatabaseBackupCommand extends Command
{
    protected $signature = 'backup:auto
                            {--force : Create a backup now, ignoring the configured interval}';

    protected $description = 'Create an automatic database backup once the configured interval has elapsed, then prune old backups';

    public function handle(DatabaseBackupService $backups): int
    {
        $interval = (int) config('backup.interval_seconds');
        $elapsed = $backups->secondsSinceLastAuto();

        if (! $this->option('force') && $elapsed !== null && $elapsed < $interval) {
            $this->info("Skipping: last auto backup was {$elapsed}s ago (interval {$interval}s).");

            return self::SUCCESS;
        }

        $state = [
            'active' => true,
            'type' => DatabaseBackupService::TYPE_AUTO,
            'started_by' => 'system',
            'started_at' => now()->toIso8601String(),
        ];

        // Share the single-backup slot with manual backups — skip this tick if a
        // backup is already running.
        if (! $backups->beginGeneration($state)) {
            $this->info('Skipping: a backup is already being generated.');

            return self::SUCCESS;
        }

        BackupStatusChanged::broadcastState($state);

        try {
            $this->info('Creating automatic backup...');
            $backup = $backups->create(DatabaseBackupService::TYPE_AUTO);
            $this->info("Created {$backup['name']} ({$backup['size_human']}).");

            $deleted = $backups->prune();
            if ($deleted !== []) {
                $this->info('Pruned '.count($deleted).' old backup(s): '.implode(', ', $deleted));
            }
        } catch (Throwable $e) {
            $this->error($e->getMessage());

            return self::FAILURE;
        } finally {
            $backups->endGeneration();
            BackupStatusChanged::broadcastState(['active' => false]);
        }

        return self::SUCCESS;
    }
}
