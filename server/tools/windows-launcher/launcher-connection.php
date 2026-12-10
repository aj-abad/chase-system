<?php

use Dotenv\Dotenv;
use Illuminate\Support\ConfigurationUrlParser;
use Illuminate\Support\Env;

require __DIR__.'/vendor/autoload.php';

try {
    $legacy = ($argv[1] ?? '') === '--legacy' && isset($argv[2]);
    if ($legacy) {
        Dotenv::create(Env::getRepository(), dirname($argv[2]), basename($argv[2]))->load();
    } elseif (($argv[1] ?? '') !== '--process') {
        exit(2);
    }

    $read = static function (string $name, mixed $default = null) use ($legacy): mixed {
        if ($legacy) {
            return Env::get($name, $default);
        }

        $value = getenv($name);

        return $value === false ? $default : $value;
    };

    try {
        $parser = new class extends ConfigurationUrlParser
        {
            /** Keep URL credentials as literal text, including passwords such as "null". */
            protected function parseStringsToNativeTypes($value)
            {
                return $value;
            }
        };
        $connection = $parser->parseConfiguration([
            'driver' => $read('DB_CONNECTION', 'pgsql'),
            'url' => $read('DB_URL'),
            'host' => $read('DB_HOST', '127.0.0.1'),
            'port' => $read('DB_PORT', '5432'),
            'database' => $read('DB_DATABASE', 'rms'),
            'username' => $read('DB_USERNAME', 'chase'),
            'password' => $read('DB_PASSWORD', ''),
            'charset' => $read('DB_CHARSET', 'utf8'),
            'sslmode' => $read('DB_SSLMODE', 'prefer'),
            'sslrootcert' => $read('DB_SSLROOTCERT'),
            'sslcert' => $read('DB_SSLCERT'),
            'sslkey' => $read('DB_SSLKEY'),
        ]);
        $database = ($connection['driver'] ?? null) === 'pgsql' ? [
            'Host' => (string) $connection['host'],
            'Port' => (string) $connection['port'],
            'Name' => (string) $connection['database'],
            'Username' => (string) $connection['username'],
            'Password' => (string) $connection['password'],
            'Charset' => (string) $connection['charset'],
            'SslMode' => (string) $connection['sslmode'],
            'SslRootCert' => (string) $connection['sslrootcert'],
            'SslCert' => (string) $connection['sslcert'],
            'SslKey' => (string) $connection['sslkey'],
        ] : null;
    } catch (InvalidArgumentException) {
        $database = null;
    }

    $settings = ['Database' => $database];
    if ($legacy) {
        $settings += [
            'AppKey' => (string) $read('APP_KEY', ''),
            'PreviousKeys' => (string) $read('APP_PREVIOUS_KEYS', ''),
            'ReverbSecret' => (string) $read('REVERB_APP_SECRET', ''),
            'SmsSource' => (string) $read('SMS_SOURCE_DB', ''),
            'SmsSourceName' => (string) $read('SMS_SOURCE_NAME', ''),
            'LegacyBackupIntervalSeconds' => (int) $read('BACKUP_INTERVAL_SECONDS', 28800),
            'LegacyBackupCount' => (int) $read('BACKUP_MAX_AUTO', 20),
            'LegacyPgDump' => (string) $read('BACKUP_PG_DUMP_BIN', ''),
        ];
    }

    echo json_encode($settings, JSON_THROW_ON_ERROR);
} catch (Throwable) {
    // The source may contain credentials. Report only a status to the launcher.
    exit(1);
}
