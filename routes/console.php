<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

if (config('backup.schedule.enabled', true)) {
    Schedule::command('app:backup --upload --prune --user="Auto Backup (6 Jam)"')
        ->everySixHours()
        ->timezone((string) config('backup.schedule.timezone', config('app.timezone', 'Asia/Jakarta')))
        ->name('auto-6h-backup')
        ->withoutOverlapping();
}
