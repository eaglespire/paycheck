<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

// Banks open, merge and close; keep our list in step with Paystack's.
Schedule::command('banks:sync')->weekly()->mondays()->at('03:00')->withoutOverlapping();
