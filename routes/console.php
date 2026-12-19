<?php

use Illuminate\Support\Facades\Schedule;

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

// DB-IP publishes a new Lite database every month.
Schedule::command('geoip:update')->monthlyOn(2, '03:00');
Schedule::command('disposable:update')->monthlyOn(3, '03:30');

// Free-trial reminders, pausing finished trials, removing data 30 days after a pause.
Schedule::call(fn () => \App\Services\StoreLifecycle::maintenance())->dailyAt('02:00')->name('stores-maintenance');
