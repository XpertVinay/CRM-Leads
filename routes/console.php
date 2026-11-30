<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

Schedule::command('crm:process-follow-up-alerts --window=60')
    ->everyFiveMinutes()
    ->withoutOverlapping();

Schedule::command('crm:process-overdue-invoices')
    ->hourly()
    ->withoutOverlapping();

Schedule::command('crm:detect-stale-deals')
    ->daily()
    ->withoutOverlapping();

Schedule::command('crm:run-assignment-scheduler')
    ->everyFiveMinutes()
    ->withoutOverlapping()
    ->onOneServer();
