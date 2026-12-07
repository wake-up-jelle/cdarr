<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

Schedule::command('cdarr:check-health')->everySixHours();
Schedule::command('cdarr:clean-recycle-bin')->daily();
Schedule::command('cdarr:prune-events')->daily();
