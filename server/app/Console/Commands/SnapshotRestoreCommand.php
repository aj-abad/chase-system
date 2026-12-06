<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\Process;

class SnapshotRestoreCommand extends Command
{
    protected $signature = 'snapshot:restore
                            {name? : Snapshot name to restore (omit to pick from list)}';

    protected $description = 'Restore a pg_dump snapshot of the database';

    public function handle(): int
    {
        $dir = storage_path('snapshots');

        if (! is_dir($dir) || empty(glob("{$dir}/*.dump"))) {
            $this->error('No snapshots found in storage/snapshots/');

            return self::FAILURE;
        }

        $name = $this->argument('name');

        if (! $name) {
            $files = collect(glob("{$dir}/*.dump"))
                ->map(fn ($f) => basename($f, '.dump'))
                ->sort()
                ->values()
                ->all();

            $name = $this->choice('Which snapshot?', $files);
        }

        $path = "{$dir}/{$name}.dump";

        if (! file_exists($path)) {
            $this->error("Snapshot not found: {$path}");

            return self::FAILURE;
        }

        $host = config('database.connections.pgsql.host');
        $port = config('database.connections.pgsql.port');
        $database = config('database.connections.pgsql.database');
        $username = config('database.connections.pgsql.username');
        $password = config('database.connections.pgsql.password');

        if (! $this->confirm("This will drop and recreate all objects in '{$database}'. Continue?")) {
            return self::SUCCESS;
        }

        $this->info("Restoring snapshot: {$name}");

        $result = Process::env(['PGPASSWORD' => $password])
            ->forever()
            ->run([
                'pg_restore',
                '-h', $host,
                '-p', (string) $port,
                '-U', $username,
                '-d', $database,
                '--clean',
                '--if-exists',
                '--no-owner',
                '--no-acl',
                // Keep the existing database intact if restoration stops before
                // the archive's keys and document sequences have been restored.
                '--single-transaction',
                $path,
            ]);

        if ($result->failed()) {
            $this->error("pg_restore failed with exit code {$result->exitCode()}.");
            if ($result->errorOutput() !== '') {
                $this->error(trim($result->errorOutput()));
            }

            return self::FAILURE;
        }

        $status = $this->call('db:check-keys');
        if ($status === self::SUCCESS) {
            $this->info('Snapshot restored.');
        }

        return $status;
    }
}
