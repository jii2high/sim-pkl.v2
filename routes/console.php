<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

// TRD §13.3: one daily pass for every passive reminder (BR-22). Validity is
// never derived from the schedule — links and visit letters are checked on
// read — so a missed run only delays a notification.
Schedule::command('app:send-daily-reminders')
    ->dailyAt('07:00')
    ->timezone('Asia/Jakarta')
    ->withoutOverlapping();
