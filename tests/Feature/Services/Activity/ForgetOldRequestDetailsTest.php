<?php

use App\Models\AuditLog;
use Illuminate\Console\Scheduling\Event;
use Illuminate\Console\Scheduling\Schedule;

it('clears the IP address and browser from entries older than a year, keeping the entry', function () {
    $old = AuditLog::factory()->at(now()->subMonths(12)->subDay())->create();
    $recent = AuditLog::factory()->at(now()->subMonths(11))->create();

    $this->artisan('audit:forget-request-details')
        ->expectsOutputToContain('Cleared request details from 1 audit log entry.')
        ->assertSuccessful();

    expect($old->fresh())
        ->ip_address->toBeNull()
        ->user_agent->toBeNull()
        ->event->toBe($old->event)
        ->properties->toBe($old->properties)
        ->and($recent->fresh()->ip_address)->not->toBeNull();
});

it('is scheduled to run at 04:00 on the first of each month', function () {
    $event = collect(app(Schedule::class)->events())
        ->first(fn (Event $event): bool => str_contains((string) $event->command, 'audit:forget-request-details'));

    expect($event?->expression)->toBe('0 4 1 * *');
});
