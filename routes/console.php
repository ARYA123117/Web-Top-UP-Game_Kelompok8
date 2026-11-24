<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

// Jaring pengaman otomatisasi top up. Butuh cron di server:
//   * * * * * cd /path/ke/suki-cell && php artisan schedule:run >> /dev/null 2>&1
Schedule::command('suki:sync-orders')->everyMinute()->withoutOverlapping();
