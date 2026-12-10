<?php

use Illuminate\Database\Connectors\PostgresConnector;

require __DIR__.'/vendor/autoload.php';

if (! extension_loaded('pdo_pgsql')) {
    exit(4);
}

try {
    require __DIR__.'/bootstrap/app.php';
    $config = (require __DIR__.'/config/database.php')['connections']['pgsql'];
    $connection = (new PostgresConnector)->connect($config);
    $connection->query('SELECT 1');
} catch (PDOException $error) {
    $state = (string) $error->getCode();

    // Some libpq versions report an authentication failure as a generic connection error.
    $rejected = str_starts_with($state, '28') ||
        str_contains($error->getMessage(), 'password authentication failed');
    exit($rejected ? 3 : 2);
} catch (Throwable) {
    exit(4);
}
