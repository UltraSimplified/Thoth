<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

// The nightly database backup (spec section 10), at 02:00 in the app's timezone.
Schedule::command('backup:nightly')->dailyAt('02:00');
