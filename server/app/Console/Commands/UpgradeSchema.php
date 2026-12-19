<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Database\Migrations\Migrator;
use Illuminate\Support\Facades\DB;

class UpgradeSchema extends Command
{
    protected $signature = 'chase:upgrade-schema {--launcher : Wait for the Windows launcher before upgrading an existing database}';

    protected $description = 'Apply pending Chase migrations under a database lock';

    /** Apply pending migrations while the same PostgreSQL session holds the upgrade lock. */
    public function handle(Migrator $migrator): int
    {
        $connection = DB::connection();
        if ($connection->getDriverName() !== 'pgsql') {
            $this->error('Chase schema upgrades require a PostgreSQL target.');

            return self::FAILURE;
        }

        $pdo = $connection->getPdo();
        if (! $pdo->query('SELECT pg_try_advisory_lock(15042026, 8050)')->fetchColumn()) {
            $this->error('Another Chase process is changing this database.');

            return self::FAILURE;
        }

        try {
            $repository = $migrator->getRepository();
            $applied = $repository->repositoryExists() ? $repository->getRan() : [];
            $files = $migrator->getMigrationFiles([...$migrator->paths(), database_path('migrations')]);
            $pending = array_diff(array_keys($files), $applied);
            if ($pending === []) {
                return self::SUCCESS;
            }

            $hasTables = $pdo->query(
                "SELECT EXISTS (SELECT 1 FROM pg_tables WHERE schemaname NOT IN ('pg_catalog', 'information_schema'))"
            )->fetchColumn();
            if ($hasTables && ! $this->confirmedByLauncher()) {
                $this->error('Start ChaseRMS.exe to upgrade an existing installation.');

                return self::FAILURE;
            }

            if ($this->option('launcher')) {
                fwrite(STDOUT, 'CHASE_MIGRATIONS_STARTING '.count($pending)."\n");
                fflush(STDOUT);
            }

            return $this->call('migrate', ['--force' => true]);
        } finally {
            $pdo->query('SELECT pg_advisory_unlock(15042026, 8050)');
        }
    }

    /** Ask the launcher to finish its pre-upgrade work before releasing migrations. */
    private function confirmedByLauncher(): bool
    {
        if (! $this->option('launcher')) {
            return false;
        }

        fwrite(STDOUT, "CHASE_UPGRADE_READY\n");
        fflush(STDOUT);
        $response = fgets(STDIN);

        if ($response === false) {
            return false;
        }

        // .NET Framework can prepend a UTF-8 BOM to redirected process input.
        if (str_starts_with($response, "\xEF\xBB\xBF")) {
            $response = substr($response, 3);
        }

        return trim($response) === 'continue';
    }
}
