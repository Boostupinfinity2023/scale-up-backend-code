<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

Schedule::command('attendance:auto-checkout')
    ->dailyAt('19:00')
    ->withoutOverlapping()
    ->timezone(config('app.timezone'));

Schedule::command('attendance:expire-disable-auto-checkout')
    ->dailyAt('00:00')
    ->withoutOverlapping()
    ->timezone(config('app.timezone'));
