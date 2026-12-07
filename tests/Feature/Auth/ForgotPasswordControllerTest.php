<?php

use App\Models\User;
use App\Notifications\Auth\QueuedResetPassword;
use Illuminate\Notifications\SendQueuedNotifications;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Queue;

it('renders the forgot password form', function () {
    $this->get(route('password.request'))
        ->assertOk()
        ->assertSee('Reset your password');
});

it('emails a reset link to a registered user', function () {
    Notification::fake();
    $user = User::factory()->create();

    $this->from(route('password.request'))
        ->post(route('password.email'), ['email' => $user->email])
        ->assertRedirect(route('password.request'))
        ->assertSessionHas('status', 'We have emailed your password reset link.');

    Notification::assertSentTo($user, QueuedResetPassword::class);
});

it('queues the reset email instead of sending it during the request', function () {
    Queue::fake();
    $user = User::factory()->create();

    $this->post(route('password.email'), ['email' => $user->email]);

    Queue::assertPushed(
        SendQueuedNotifications::class,
        fn (SendQueuedNotifications $job) => $job->notification instanceof QueuedResetPassword,
    );
});
