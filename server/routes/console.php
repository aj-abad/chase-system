<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

// Automatic database backups. The command runs every minute but only creates a
// new dump once config('backup.interval_seconds') has elapsed since the last
// auto backup, so the interval stays configurable in seconds (default 8h)
// despite the scheduler's per-minute granularity.
Schedule::command('backup:auto')->everyMinute()->withoutOverlapping();
