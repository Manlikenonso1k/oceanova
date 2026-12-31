<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

Schedule::command('newsletter:send')->cron('0 10 */3 * *');

// These need the server's cron to run "php artisan schedule:run" every minute.
Schedule::command('bookings:expire-holds')->everyMinute()->withoutOverlapping();
Schedule::command('payments:check')->everyFiveMinutes()->withoutOverlapping();
Schedule::command('promotions:email')->hourly()->withoutOverlapping();
