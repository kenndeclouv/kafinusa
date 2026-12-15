<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

if (config('backup.schedule.enabled', true)) {
    Schedule::command('app:backup --upload --prune --user="Auto Backup (00:00)"')
        ->dailyAt((string) config('backup.schedule.time', '00:00'))
        ->timezone((string) config('backup.schedule.timezone', config('app.timezone', 'Asia/Jakarta')))
        ->name('auto-daily-backup')
        ->withoutOverlapping();
}
