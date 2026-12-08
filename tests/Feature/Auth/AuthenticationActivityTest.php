<?php

use App\Enums\AuditEvent;
use App\Models\AuditLog;
use App\Models\User;
use Illuminate\Support\Facades\Password;

it('records a sign-in with the IP address and browser, outside any business', function () {
    $user = User::factory()->create();

    $this->withServerVariables(['REMOTE_ADDR' => '102.89.1.10'])
        ->withHeader('User-Agent', 'Mozilla/5.0 (iPhone; CPU iPhone OS 18_1 like Mac OS X) Version/18.1 Mobile/15E148 Safari/604.1')
        ->post(route('login'), ['email' => $user->email, 'password' => 'password']);

    expect(AuditLog::sole())
        ->event->toBe(AuditEvent::UserLoggedIn)
        ->actor_id->toBe($user->id)
        ->business_id->toBeNull()
        ->ip_address->toBe('102.89.1.10')
        ->deviceSummary()->toBe('Safari on iOS');
});

it('records a failed sign-in with the email typed, never the password', function () {
    $user = User::factory()->create(['email' => 'bisi@example.com']);

    $this->post(route('login'), ['email' => 'Bisi@Example.com', 'password' => 'my-secret-guess']);

    $entry = AuditLog::sole();

    expect($entry)
        ->event->toBe(AuditEvent::UserLoginFailed)
        ->actor_id->toBeNull()
        ->subject_id->toBe($user->id)
        ->description()->toBe('Someone failed to sign in as bisi@example.com')
        ->and(json_encode($entry->getAttributes()))->not->toContain('my-secret-guess');
});

it('records signing out', function () {
    $user = User::factory()->create();

    $this->actingAs($user)->post(route('logout'));

    expect(AuditLog::sole())->event->toBe(AuditEvent::UserLoggedOut)->actor_id->toBe($user->id);
});

it('records a new account, then its first sign-in', function () {
    $this->post(route('register'), [
        'name' => 'Bisi Adeyemi',
        'email' => 'bisi@example.com',
        'password' => 'secret-password',
        'password_confirmation' => 'secret-password',
    ]);

    expect(AuditLog::oldest('id')->pluck('event')->all())->toBe([AuditEvent::UserRegistered, AuditEvent::UserLoggedIn]);
});

it('records a password reset', function () {
    $user = User::factory()->create();

    $this->post(route('password.update'), [
        'token' => Password::createToken($user),
        'email' => $user->email,
        'password' => 'new-secret-password',
        'password_confirmation' => 'new-secret-password',
    ]);

    expect(AuditLog::where('event', AuditEvent::UserPasswordReset)->sole()->actor_id)->toBe($user->id);
});
