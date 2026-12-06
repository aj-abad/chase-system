<?php

namespace App\Services;

use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Process;
use InvalidArgumentException;
use RuntimeException;

/**
 * Creates, lists, prunes and deletes pg_dump backups on the local disk.
 *
 * Backups are distinguished by filename prefix:
 *   auto-{timestamp}.dump    — created by the scheduled job, subject to retention
 *   manual-{timestamp}.dump  — created on demand, kept until deleted by hand
 *
 * Only "auto" backups are pruned, so manual backups never count toward the
 * configured retention limit.
 */
class DatabaseBackupService
{
    public const TYPE_AUTO = 'auto';

    public const TYPE_MANUAL = 'manual';

    /** Cache key holding the shared "a backup is generating" flag. */
    public const LOCK_KEY = 'backups:generating';

    /**
     * Atomically claim the single-backup slot. Returns false if a backup is
     * already generating. The TTL is a self-healing backstop in case a worker
     * dies without releasing the flag.
     *
     * @param  array  $state  ['active' => true, 'type' => ..., 'started_by' => ..., 'started_at' => ...]
     */
    public function beginGeneration(array $state): bool
    {
        return Cache::add(self::LOCK_KEY, $state, (int) config('backup.lock_ttl'));
    }

    /** Release the single-backup slot. Idempotent. */
    public function endGeneration(): void
    {
        Cache::forget(self::LOCK_KEY);
    }

    /** Current generation state, or null when idle. */
    public function generationState(): ?array
    {
        return Cache::get(self::LOCK_KEY);
    }

    /**
     * Run pg_dump for the given type and return the new backup's metadata.
     */
    public function create(string $type = self::TYPE_AUTO): array
    {
        if (! in_array($type, [self::TYPE_AUTO, self::TYPE_MANUAL], true)) {
            throw new InvalidArgumentException("Invalid backup type: {$type}");
        }

        $dir = $this->directory();
        if (! is_dir($dir)) {
            mkdir($dir, 0755, true);
        }

        $filename = "{$type}-".now()->format('Y-m-d_His').'.dump';
        $path = "{$dir}/{$filename}";

        $db = config('database.connections.pgsql');

        $result = Process::env(['PGPASSWORD' => $db['password']])
            ->timeout(600)
            ->run([
                config('backup.pg_dump'),
                '-h', $db['host'],
                '-p', (string) $db['port'],
                '-U', $db['username'],
                '-Fc',
                '-f', $path,
                $db['database'],
            ]);

        if ($result->failed()) {
            // Drop a partial/empty file if pg_dump aborted mid-write.
            if (is_file($path)) {
                @unlink($path);
            }

            throw new RuntimeException('pg_dump failed: '.trim($result->errorOutput()));
        }

        return $this->metadata($path);
    }

    /**
     * Delete the oldest auto backups beyond the configured retention limit.
     * Returns the filenames that were removed.
     */
    public function prune(): array
    {
        $max = max(0, (int) config('backup.max_auto'));
        $auto = $this->files(self::TYPE_AUTO); // oldest first

        $deleted = [];
        while (count($auto) > $max) {
            $path = array_shift($auto);
            if (@unlink($path)) {
                $deleted[] = basename($path);
            }
        }

        return $deleted;
    }

    /**
     * All backups (auto + manual) as metadata arrays, newest first.
     */
    public function list(): array
    {
        $files = array_merge(
            $this->files(self::TYPE_AUTO),
            $this->files(self::TYPE_MANUAL),
        );

        $items = array_map(fn (string $path) => $this->metadata($path), $files);

        usort($items, fn (array $a, array $b) => $b['created_at'] <=> $a['created_at']);

        return $items;
    }

    /**
     * Seconds since the most recent auto backup, or null if none exist.
     */
    public function secondsSinceLastAuto(): ?int
    {
        $auto = $this->files(self::TYPE_AUTO); // oldest first
        if ($auto === []) {
            return null;
        }

        return time() - filemtime(end($auto));
    }

    /**
     * Permanently delete a single backup file by name.
     */
    public function delete(string $filename): void
    {
        $path = $this->resolve($filename);

        if (! is_file($path)) {
            throw new RuntimeException("Backup not found: {$filename}");
        }

        @unlink($path);
    }

    /**
     * Validate a filename and return its absolute path (guards path traversal).
     */
    public function resolve(string $filename): string
    {
        if (! $this->isValidFilename($filename)) {
            throw new RuntimeException("Invalid backup filename: {$filename}");
        }

        return $this->directory().'/'.$filename;
    }

    public function isValidFilename(string $filename): bool
    {
        return (bool) preg_match('/^(auto|manual)-\d{4}-\d{2}-\d{2}_\d{6}\.dump$/', $filename);
    }

    public function directory(): string
    {
        return config('backup.path');
    }

    /**
     * Backup file paths of a given type, sorted oldest -> newest by mtime.
     *
     * @return list<string>
     */
    private function files(string $type): array
    {
        $glob = glob($this->directory()."/{$type}-*.dump") ?: [];
        usort($glob, fn (string $a, string $b) => filemtime($a) <=> filemtime($b));

        return $glob;
    }

    private function metadata(string $path): array
    {
        $filename = basename($path);
        $type = str_starts_with($filename, self::TYPE_MANUAL.'-')
            ? self::TYPE_MANUAL
            : self::TYPE_AUTO;
        $size = (int) (filesize($path) ?: 0);

        return [
            'name' => $filename,
            'type' => $type,
            'size' => $size,
            'size_human' => $this->humanSize($size),
            'created_at' => Carbon::createFromTimestamp(filemtime($path))->toIso8601String(),
        ];
    }

    private function humanSize(int $bytes): string
    {
        $units = ['B', 'KB', 'MB', 'GB', 'TB'];
        $size = (float) $bytes;
        $i = 0;
        while ($size >= 1024 && $i < count($units) - 1) {
            $size /= 1024;
            $i++;
        }

        return round($size, 2).' '.$units[$i];
    }
}
