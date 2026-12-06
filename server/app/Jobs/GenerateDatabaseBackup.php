<?php

namespace App\Jobs;

use App\Events\BackupStatusChanged;
use App\Services\DatabaseBackupService;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Throwable;

/**
 * Runs a manual pg_dump off the request thread. The busy flag is acquired by
 * the caller (controller) before dispatch; this job always releases it and
 * broadcasts completion, so the shared "generating" state resets the moment the
 * dump finishes — success or failure.
 */
class GenerateDatabaseBackup implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    /** No retries — a failed dump must not re-run while holding the busy flag. */
    public int $tries = 1;

    /** Allow long-running dumps (large databases). */
    public int $timeout = 1800;

    public function __construct(public readonly string $type) {}

    public function handle(DatabaseBackupService $backups): void
    {
        try {
            $backups->create($this->type);
        } finally {
            $backups->endGeneration();
            BackupStatusChanged::broadcastState(['active' => false]);
        }
    }

    /**
     * Belt-and-suspenders: if the job is marked failed (e.g. exhausted), make
     * sure the flag is released so the button doesn't stick for everyone. Both
     * calls are idempotent.
     */
    public function failed(?Throwable $e): void
    {
        app(DatabaseBackupService::class)->endGeneration();
        BackupStatusChanged::dispatch(['active' => false]);
    }
}
