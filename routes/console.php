<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

// Production cron: * * * * * cd /path/to/app && php artisan schedule:run
Schedule::command('loans:refresh')->hourly()->withoutOverlapping();
