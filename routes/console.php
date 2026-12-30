<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Schedule::command('weddings:remind')->dailyAt('08:00')->timezone('Asia/Jakarta')->withoutOverlapping();

Schedule::command('community-links:cleanup-media')->daily()->withoutOverlapping();

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');
