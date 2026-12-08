<?php

use App\Enums\AuditEvent;
use App\Models\AuditLog;
use App\Models\User;

it('refuses to change an entry once written', function () {
    $entry = AuditLog::factory()->create();

    expect(fn () => $entry->update(['event' => AuditEvent::BankAccountRemoved]))
        ->toThrow(LogicException::class, 'Audit log entries cannot be changed.');

    expect($entry->fresh()->event)->toBe(AuditEvent::BankAccountAdded);
});

it('refuses to delete an entry', function () {
    $entry = AuditLog::factory()->create();

    expect(fn () => $entry->delete())->toThrow(LogicException::class, 'Audit log entries cannot be deleted.');

    expect(AuditLog::count())->toBe(1);
});

it('stores short type names, not class names, for the actor and subject', function () {
    $entry = AuditLog::factory()->create();

    expect($entry->getRawOriginal('actor_type'))->toBe('user')
        ->and($entry->actor)->toBeInstanceOf(User::class);
});

it('describes the entry as a sentence about who did it', function () {
    $actor = User::factory()->create(['name' => 'Tunde Bakare']);
    $entry = AuditLog::factory()->for($actor, 'actor')->create(['properties' => ['label' => 'GTBank ··6789']]);

    expect($entry->description())->toBe('Tunde Bakare added GTBank ··6789');
});

it('still names people whose account was deleted, and calls automatic jobs Paycheck', function () {
    $actor = User::factory()->create(['name' => 'Tunde Bakare']);
    $entry = AuditLog::factory()->for($actor, 'actor')->create();
    $actor->delete();

    expect($entry->fresh()->actorName())->toBe('Tunde Bakare')
        ->and(AuditLog::factory()->bySystem()->create()->actorName())->toBe('Paycheck');
});

it('describes every event without errors', function (AuditEvent $event) {
    expect($event->describe('Tunde Bakare', ['label' => 'X', 'email' => 'a@b.c', 'role' => 'staff', 'from' => 'staff', 'to' => 'accountant']))
        ->toBeString()->not->toContain(':')
        ->and($event->icon())->toBeString();
})->with(AuditEvent::cases());

it('describes a role change in plain words', function () {
    expect(AuditEvent::MemberRoleChanged->describe('Tunde Bakare', ['label' => 'Bisi Adeyemi', 'from' => 'staff', 'to' => 'accountant']))
        ->toBe('Tunde Bakare changed Bisi Adeyemi’s role from staff to accountant');
});

it('shows the time in Lagos', function () {
    $entry = AuditLog::factory()->at('2026-12-07 23:30:00')->create();

    expect($entry->happenedAt()->format('Y-m-d H:i'))->toBe('2026-12-08 00:30');
});

it('summarises the browser', function (?string $userAgent, ?string $summary) {
    expect(AuditLog::factory()->make(['user_agent' => $userAgent])->deviceSummary())->toBe($summary);
})->with([
    'Chrome on macOS' => ['Mozilla/5.0 (Macintosh; Intel Mac OS X 10_15_7) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/131.0.0.0 Safari/537.36', 'Chrome on macOS'],
    'Safari on iOS' => ['Mozilla/5.0 (iPhone; CPU iPhone OS 18_1 like Mac OS X) AppleWebKit/605.1.15 (KHTML, like Gecko) Version/18.1 Mobile/15E148 Safari/604.1', 'Safari on iOS'],
    'Edge on Windows' => ['Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/131.0.0.0 Safari/537.36 Edg/131.0.0.0', 'Edge on Windows'],
    'Chrome on Android' => ['Mozilla/5.0 (Linux; Android 14; Pixel 8) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/131.0.0.0 Mobile Safari/537.36', 'Chrome on Android'],
    'unknown' => ['curl/8.4.0', null],
    'cleared' => [null, null],
]);
