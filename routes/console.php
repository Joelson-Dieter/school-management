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


// Production safety: nightly backup, a morning check that it happened, and audit log clean-up
Schedule::command('school:backup')->dailyAt('02:00')->withoutOverlapping(360);
Schedule::command('school:backup-check')->dailyAt('09:00');
Schedule::command('recurring:generate')->dailyAt('06:30');
Schedule::command('welfare:remind')->dailyAt('06:45');
Schedule::command('stores:alerts')->dailyAt('07:00');
Schedule::command('donors:remind')->dailyAt('07:15');
Schedule::command('assets:maintenance')->dailyAt('06:50');
Schedule::command('reports:freeze')->hourly();
Schedule::command('reports:freeze --verify')->dailyAt('03:30');
Schedule::command('board:expire')->dailyAt('00:20');
Schedule::command('transport:daily')->weekdays()->at('05:00');
Schedule::command('transport:daily --alerts')->weeklyOn(1, '06:15');
Schedule::command('audit:prune')->monthlyOn(1, '03:30');
