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
    ->timezone('Asia/Kolkata');

Schedule::command('attendance:expire-disable-auto-checkout')
    ->dailyAt('00:00')
    ->withoutOverlapping()
    ->timezone('Asia/Kolkata');

Schedule::command('expense:add-daily-travel')
    ->dailyAt('00:05')
    ->withoutOverlapping()
    ->timezone('Asia/Kolkata');

Schedule::command('notifications:lead-followups')
    ->everyFiveMinutes()
    ->withoutOverlapping()
    ->timezone('Asia/Kolkata');

Schedule::command('notifications:pending-orders')
    ->dailyAt('09:00')
    ->withoutOverlapping()
    ->timezone('Asia/Kolkata');
