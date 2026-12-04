<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

// Expiration automatique des réservations non retirées
Schedule::command('reservations:expire')->everyMinute()->withoutOverlapping();

Schedule::call(new \App\Services\Operations\SchedulerHeartbeat)->name('pharmanet:scheduler-heartbeat')->everyMinute();
