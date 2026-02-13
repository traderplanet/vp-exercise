<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

// Schedule weekly report (Monday at 6:00 AM)
Schedule::command('leads:generate-report --type=weekly')
    ->weekly()
    ->mondays()
    ->at('06:00')
    ->timezone('America/New_York');

// Schedule monthly report (First day of month at 6:00 AM)
Schedule::command('leads:generate-report --type=monthly')
    ->monthlyOn(1, '06:00')
    ->timezone('America/New_York');
