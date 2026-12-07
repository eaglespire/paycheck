<?php

use App\Models\User;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Support\Facades\Notification;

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

    Notification::assertSentTo($user, ResetPassword::class);
});
