<?php

namespace App\Console\Commands\Etl\Support;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use RuntimeException;
use Symfony\Component\Process\Process;

/**
 * Executes a Postgres SQL script produced by SybaseSqlConverter.
 *
 * Strategy:
 *   1. If `psql` is on PATH, stream the file straight through it —
 *      this is the only sane option for multi-million-line dumps.
 *   2. Otherwise, fall back to statement-by-statement execution via
 *      DB::unprepared(), splitting on bare `;` lines.
 */
class PostgresSqlRunner
{
    public function run(
        string $sqlPath,
        Command $cmd,
        string $connection = 'pgsql',
        bool $strict = false,
        ?string $errorLog = null
    ): int {
        if (! is_file($sqlPath)) {
            $cmd->error("Converted SQL not found: {$sqlPath}");

            return Command::FAILURE;
        }

        if ($this->hasPsql() && $strict) {
            return $this->runWithPsql($sqlPath, $cmd, $connection);
        }

        if ($this->hasPsql() && ! $strict) {
            $cmd->warn('psql found but --strict is off — using in-process runner so individual failures can be skipped.');
        } else {
            $cmd->warn('psql not found on PATH — using in-process executor. This is slower than psql.');
        }

        return $this->runInProcess($sqlPath, $cmd, $connection, $strict, $errorLog);
    }

    private function hasPsql(): bool
    {
        $proc = Process::fromShellCommandline('command -v psql');
        $proc->run();

        return $proc->isSuccessful();
    }

    private function runWithPsql(string $sqlPath, Command $cmd, string $connection): int
    {
        $cfg = config("database.connections.{$connection}");
        if (! is_array($cfg)) {
            throw new RuntimeException("Unknown DB connection: {$connection}");
        }

        $env = [
            'PGHOST' => $cfg['host'] ?? '127.0.0.1',
            'PGPORT' => (string) ($cfg['port'] ?? 5432),
            'PGUSER' => $cfg['username'] ?? '',
            'PGPASSWORD' => $cfg['password'] ?? '',
            'PGDATABASE' => $cfg['database'] ?? '',
        ];

        $cmd->info('Executing via psql…');

        $process = new Process(
            ['psql', '-v', 'ON_ERROR_STOP=1', '-f', $sqlPath],
            null,
            $env,
            null,
            null  // no timeout
        );

        $exit = $process->run(function ($type, $buf) use ($cmd) {
            if ($type === Process::ERR) {
                $cmd->getOutput()->write("<comment>{$buf}</comment>");
            } else {
                $cmd->getOutput()->write($buf);
            }
        });

        return $exit === 0 ? Command::SUCCESS : Command::FAILURE;
    }

    /**
     * @param  bool  $strict  abort on first failure when true; otherwise log
     *                        each failure and keep going.
     * @param  string|null  $errorLog  path to write failed-statement detail.
     */
    private function runInProcess(
        string $sqlPath,
        Command $cmd,
        string $connection,
        bool $strict = false,
        ?string $errorLog = null
    ): int {
        $fh = fopen($sqlPath, 'r');
        if ($fh === false) {
            throw new RuntimeException("Cannot open SQL: {$sqlPath}");
        }
        $err = $errorLog !== null ? fopen($errorLog, 'w') : null;

        $stmt = '';
        $count = 0;
        $failed = 0;
        $bar = $cmd->getOutput()->createProgressBar();
        $bar->start();

        DB::connection($connection)->getPdo();

        while (($line = fgets($fh)) !== false) {
            // Skip pure comment lines / blank.
            $stripped = ltrim($line);
            if ($stripped === '' || str_starts_with($stripped, '--')) {
                continue;
            }
            $stmt .= $line;

            if ($this->endsStatement($stmt)) {
                $sql = rtrim(rtrim($stmt), ';');
                $stmt = '';
                if ($sql === '') {
                    continue;
                }
                try {
                    DB::connection($connection)->unprepared($sql);
                } catch (\Throwable $e) {
                    if ($strict) {
                        fclose($fh);
                        if ($err !== null) {
                            fclose($err);
                        }
                        $bar->finish();
                        $cmd->newLine();
                        $cmd->error("Failed on statement #".($count + 1).': '.$e->getMessage());
                        $cmd->line(mb_substr($sql, 0, 500));

                        return Command::FAILURE;
                    }
                    $failed++;
                    if ($err !== null) {
                        fwrite($err, "-- #".($count + 1).": ".$e->getMessage()."\n");
                        fwrite($err, $sql."\n;\n\n");
                    }
                }
                $count++;
                if ($count % 100 === 0) {
                    $bar->advance(100);
                }
            }
        }

        if (trim($stmt) !== '') {
            try {
                DB::connection($connection)->unprepared(rtrim(rtrim($stmt), ';'));
            } catch (\Throwable $e) {
                if ($strict) {
                    throw $e;
                }
                $failed++;
            }
            $count++;
        }

        fclose($fh);
        if ($err !== null) {
            fclose($err);
        }
        $bar->finish();
        $cmd->newLine();
        $cmd->info("Executed {$count} statements; {$failed} failed.");
        if ($failed > 0 && $errorLog !== null) {
            $cmd->warn("Failed statements written to: {$errorLog}");
        }

        return Command::SUCCESS;
    }

    private function endsStatement(string $buf): bool
    {
        // A semicolon at end-of-line (ignoring trailing whitespace) ends a
        // statement. The converter emits one statement per ";\n", so this
        // simple check is sufficient and avoids tokenizing every line.
        return preg_match('/;\s*$/', $buf) === 1;
    }
}
