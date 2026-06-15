<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

// Hard-delete expired statuses + their media hourly. Query-level filtering
// already hides expired statuses instantly; this reclaims storage.
Schedule::command('statuses:purge-expired')->hourly();
