<?php

use Illuminate\Foundation\Bootstrap\LoadConfiguration;
use Illuminate\Foundation\Bootstrap\LoadEnvironmentVariables;
use Illuminate\Support\ConfigurationUrlParser;
use Illuminate\Support\Env;

require __DIR__.'/vendor/autoload.php';
$app = require __DIR__.'/bootstrap/app.php';
(new LoadEnvironmentVariables)->bootstrap($app);
(new LoadConfiguration)->bootstrap($app);

$config = $app['config'];
$name = $config->get('database.default');
$connection = (new ConfigurationUrlParser)->parseConfiguration(
    $config->get("database.connections.{$name}", [])
);

if (($connection['driver'] ?? null) !== 'pgsql') {
    fwrite(STDERR, "Chase requires a PostgreSQL target.\n");
    exit(1);
}

echo json_encode([
    'Database' => [
        'Host' => (string) $connection['host'],
        'Port' => (string) $connection['port'],
        'Name' => (string) $connection['database'],
        'Username' => (string) $connection['username'],
        'Password' => (string) $connection['password'],
        'SslMode' => (string) ($connection['sslmode'] ?? 'prefer'),
        'SslRootCert' => (string) ($connection['sslrootcert'] ?? ''),
        'SslCert' => (string) ($connection['sslcert'] ?? ''),
        'SslKey' => (string) ($connection['sslkey'] ?? ''),
    ],
    'LegacyBackupIntervalSeconds' => (int) Env::get('BACKUP_INTERVAL_SECONDS', 28800),
    'LegacyBackupCount' => (int) Env::get('BACKUP_MAX_AUTO', 20),
    'LegacyPgDump' => (string) Env::get('BACKUP_PG_DUMP_BIN', ''),
], JSON_THROW_ON_ERROR);
