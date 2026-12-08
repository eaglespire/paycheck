<?php

use App\Models\User;
use App\Notifications\Auth\QueuedVerifyEmail;
use Illuminate\Notifications\SendQueuedNotifications;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Queue;
use Illuminate\Validation\Rules\Password;

it('renders the registration form', function () {
    $this->get(route('register'))
        ->assertOk()
        ->assertSee('Create your account');
});

it('creates an unverified user, emails a verification link and logs them in', function () {
    Notification::fake();

    $this->post(route('register'), [
        'name' => 'Bisi Adeyemi',
        'email' => 'bisi@example.com',
        'password' => 'secret-password',
        'password_confirmation' => 'secret-password',
    ])->assertRedirect(route('dashboard'));

    $user = User::sole();

    expect($user)
        ->name->toBe('Bisi Adeyemi')
        ->email->toBe('bisi@example.com')
        ->hasVerifiedEmail()->toBeFalse();

    $this->assertAuthenticatedAs($user);
    Notification::assertSentTo($user, QueuedVerifyEmail::class);
});

it('queues the verification email instead of sending it during the request', function () {
    Queue::fake();

    $this->post(route('register'), [
        'name' => 'Bisi Adeyemi',
        'email' => 'bisi@example.com',
        'password' => 'secret-password',
        'password_confirmation' => 'secret-password',
    ]);

    Queue::assertPushed(
        SendQueuedNotifications::class,
        fn (SendQueuedNotifications $job) => $job->notification instanceof QueuedVerifyEmail,
    );
});

it('requires a name, email and password', function () {
    $this->post(route('register'), [])
        ->assertSessionHasErrors([
            'name' => 'The name field is required.',
            'email' => 'The email field is required.',
            'password' => 'The password field is required.',
        ]);

    $this->assertGuest();
});

it('rejects an email address that is already registered', function () {
    $existingUser = User::factory()->create();

    $this->post(route('register'), [
        'name' => 'Someone Else',
        'email' => $existingUser->email,
        'password' => 'secret-password',
        'password_confirmation' => 'secret-password',
    ])->assertSessionHasErrors(['email' => 'The email has already been taken.']);

    expect(User::count())->toBe(1);
});

it('keeps the email address of a deleted user taken', function () {
    $deletedUser = User::factory()->trashed()->create();

    $this->post(route('register'), [
        'name' => 'Someone Else',
        'email' => $deletedUser->email,
        'password' => 'secret-password',
        'password_confirmation' => 'secret-password',
    ])->assertSessionHasErrors(['email' => 'The email has already been taken.']);

    expect(User::withTrashed()->count())->toBe(1);
});

it('applies the app-wide default password rules', function () {
    Password::defaults(fn () => Password::min(12)->symbols());

    $this->post(route('register'), [
        'name' => 'Bisi Adeyemi',
        'email' => 'bisi@example.com',
        'password' => 'shortpass',
        'password_confirmation' => 'shortpass',
    ])
        ->assertSessionHasErrors(['password' => 'The password field must be at least 12 characters.'])
        ->assertSessionHasErrors(['password' => 'The password field must contain at least one symbol.']);

    $this->assertDatabaseEmpty('users');
});

it('rejects a password confirmation that does not match', function () {
    $this->post(route('register'), [
        'name' => 'Bisi Adeyemi',
        'email' => 'bisi@example.com',
        'password' => 'secret-password',
        'password_confirmation' => 'different-password',
    ])->assertSessionHasErrors(['password' => 'The password field confirmation does not match.']);

    $this->assertDatabaseEmpty('users');
});
