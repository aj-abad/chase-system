<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Automatic backup interval (seconds)
    |--------------------------------------------------------------------------
    |
    | How often the scheduled job creates an automatic database backup.
    | Default: 8 hours. The scheduler runs every minute and creates a new
    | auto backup only once this many seconds have elapsed since the last one,
    | so any interval >= 60s is honoured despite per-minute cron granularity.
    |
    */

    'interval_seconds' => (int) env('BACKUP_INTERVAL_SECONDS', 8 * 60 * 60),

    /*
    |--------------------------------------------------------------------------
    | Maximum automatic backups to retain
    |--------------------------------------------------------------------------
    |
    | Older automatic backups beyond this count are pruned (oldest first).
    | Manually-created backups are never pruned and do NOT count toward this
    | limit.
    |
    */

    'max_auto' => (int) env('BACKUP_MAX_AUTO', 20),

    /*
    |--------------------------------------------------------------------------
    | Backup directory
    |--------------------------------------------------------------------------
    |
    | Absolute path where dump files are written. Created on first backup.
    |
    */

    'path' => storage_path('app/backups'),

    /*
    |--------------------------------------------------------------------------
    | pg_dump binary
    |--------------------------------------------------------------------------
    |
    | Path to the pg_dump executable. Defaults to whatever is on PATH. Override
    | when libpq isn't on PATH, e.g. /opt/homebrew/opt/libpq/bin/pg_dump.
    |
    */

    'pg_dump' => env('BACKUP_PG_DUMP_BIN', 'pg_dump'),

    /*
    |--------------------------------------------------------------------------
    | Generation lock TTL (seconds)
    |--------------------------------------------------------------------------
    |
    | How long the shared "a backup is generating" flag may live before it is
    | force-expired. Self-healing backstop for a crashed worker; must exceed the
    | longest expected dump. Default: 30 minutes.
    |
    */

    'lock_ttl' => (int) env('BACKUP_LOCK_TTL', 1800),

];
