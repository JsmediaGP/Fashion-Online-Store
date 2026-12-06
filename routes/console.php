<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

Schedule::command('custom-orders:send-reminders')
    ->hourly()
    ->withoutOverlapping(30);

Schedule::command('orders:cancel-unpaid')
    ->hourly()
    ->withoutOverlapping(30);

Schedule::command('orders:confirm-deliveries')
    ->hourly()
    ->withoutOverlapping(30);

Schedule::command('orders:process-issues')
    ->hourly()
    ->withoutOverlapping(30);
