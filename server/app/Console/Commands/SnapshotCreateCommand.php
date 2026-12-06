<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\Process;

class SnapshotCreateCommand extends Command
{
    protected $signature = 'snapshot:create
                            {name? : Optional snapshot name (defaults to timestamp)}';

    protected $description = 'Create a pg_dump snapshot of the database';

    public function handle(): int
    {
        $dir = storage_path('snapshots');

        if (! is_dir($dir)) {
            mkdir($dir, 0755, true);
        }

        $name = $this->argument('name') ?? now()->format('Y-m-d_His');
        $path = "{$dir}/{$name}.dump";

        $host = config('database.connections.pgsql.host');
        $port = config('database.connections.pgsql.port');
        $database = config('database.connections.pgsql.database');
        $username = config('database.connections.pgsql.username');
        $password = config('database.connections.pgsql.password');

        $this->info("Creating snapshot: {$name}");

        $result = Process::env(['PGPASSWORD' => $password])
            // A dump killed part-way restores the data without its primary
            // keys and sequence values (see snapshot:restore).
            ->forever()
            ->run([
                'pg_dump',
                '-h', $host,
                '-p', (string) $port,
                '-U', $username,
                '-Fc',
                '-f', $path,
                $database,
            ]);

        if ($result->failed()) {
            $this->error('pg_dump failed:');
            $this->error($result->errorOutput());

            return self::FAILURE;
        }

        $size = number_format(filesize($path) / 1024 / 1024, 2);
        $this->info("Snapshot saved to {$path} ({$size} MB)");

        return self::SUCCESS;
    }
}
