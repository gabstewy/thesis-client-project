<?php

use App\Services\Grading\InitialReleaseService;
use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

Schedule::command('notifications:week-warning')->dailyAt('08:00')->withoutOverlapping();

Artisan::command('grades:release-initial', function (InitialReleaseService $service) {
    $this->info('Releases run: '.$service->releaseDue());
})->purpose('Release initial grades whose date has arrived');

Schedule::command('grades:release-initial')->dailyAt('07:00')->withoutOverlapping();
