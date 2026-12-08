<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

// Banks open, merge and close; keep our list in step with Paystack's.
Schedule::command('banks:sync')->weekly()->mondays()->at('03:00')->withoutOverlapping();

// IP addresses and browser details are personal data; clear them from audit entries after a year.
Schedule::command('audit:forget-request-details')->monthly()->at('04:00')->withoutOverlapping();

// Trial reminders, missed Paystack webhooks and lapsed subscriptions. Access itself ends on time without this.
Schedule::command('billing:check')->dailyAt('06:00')->timezone(config()->string('app.display_timezone'))->withoutOverlapping();
