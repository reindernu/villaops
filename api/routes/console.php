<?php

declare(strict_types=1);

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

$url = config('services.heartbeats.backup');
Schedule::command('backup:run')->dailyAt('03:00')->timezone('Asia/Makassar')->pingOnSuccessIf(filled($url), $url);
Schedule::command('backup:clean')->weeklyOn(0, '03:30')->timezone('Asia/Makassar');
Schedule::command('backup:monitor')->dailyAt('04:00')->timezone('Asia/Makassar');
