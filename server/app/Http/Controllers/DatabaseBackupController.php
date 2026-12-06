<?php

namespace App\Http\Controllers;

use App\Events\BackupStatusChanged;
use App\Jobs\GenerateDatabaseBackup;
use App\Services\DatabaseBackupService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\URL;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class DatabaseBackupController extends Controller
{
    public function __construct(private readonly DatabaseBackupService $backups) {}

    /**
     * List all backups (auto + manual) with a signed download link for each.
     */
    public function index(): JsonResponse
    {
        $data = array_map(function (array $backup) {
            $backup['download_url'] = $this->downloadUrl($backup['name']);

            return $backup;
        }, $this->backups->list());

        return response()->json([
            'data' => $data,
            'meta' => [
                'interval_seconds' => (int) config('backup.interval_seconds'),
                'max_auto' => (int) config('backup.max_auto'),
            ],
            // Shared, server-side busy state — survives reloads, identical for all
            // users. Null when idle.
            'generating' => $this->backups->generationState(),
        ]);
    }

    /**
     * Trigger a manual backup. Only one backup (auto or manual) may run at a
     * time: we atomically claim the shared slot, broadcast the busy state, then
     * run the dump off-thread on the queue. The job releases the slot and
     * broadcasts completion when done. Manual backups are exempt from retention
     * pruning.
     */
    public function store(Request $request): JsonResponse
    {
        $state = [
            'active' => true,
            'type' => DatabaseBackupService::TYPE_MANUAL,
            'started_by' => $request->user()?->name,
            'started_at' => now()->toIso8601String(),
        ];

        abort_unless(
            $this->backups->beginGeneration($state),
            409,
            'A backup is already being generated.',
        );

        BackupStatusChanged::broadcastState($state);
        GenerateDatabaseBackup::dispatch(DatabaseBackupService::TYPE_MANUAL);

        return response()->json($state, 202);
    }

    /**
     * Delete a backup (auto or manual) by filename.
     */
    public function destroy(string $filename): JsonResponse
    {
        abort_unless($this->backups->isValidFilename($filename), 422, 'Invalid backup filename.');
        abort_unless(is_file($this->backups->resolve($filename)), 404, 'Backup not found.');

        $this->backups->delete($filename);

        return response()->json(['deleted' => $filename]);
    }

    /**
     * Stream a backup file for download. Guarded by a signed, time-limited URL
     * (see routes/api.php) so it works as a plain anchor href without a session.
     */
    public function download(string $filename): BinaryFileResponse
    {
        abort_unless($this->backups->isValidFilename($filename), 422);

        $path = $this->backups->resolve($filename);
        abort_unless(is_file($path), 404);

        return response()->download($path, $filename, [
            'Content-Type' => 'application/octet-stream',
        ]);
    }

    private function downloadUrl(string $filename): string
    {
        // Relative URL (absolute: false) so the link is independent of APP_URL;
        // the client prepends its configured backend origin. Validated by the
        // `signed:relative` middleware on the download route.
        return URL::temporarySignedRoute(
            'database-backups.download',
            now()->addMinutes(30),
            ['filename' => $filename],
            absolute: false,
        );
    }
}
