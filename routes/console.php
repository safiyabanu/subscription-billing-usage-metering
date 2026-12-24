<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');
Schedule::command('usage:aggregate')
    ->dailyAt('00:10');
    Schedule::command('billing:generate-invoices')
    ->dailyAt('00:10');
