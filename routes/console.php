<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

// Notifications: send due messages every minute, and fee reminders each morning
Schedule::command('notifications:send')->everyMinute()->withoutOverlapping();
Schedule::command('notifications:fee-reminders')->dailyAt('08:00')->withoutOverlapping();
