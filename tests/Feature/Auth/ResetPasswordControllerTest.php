<?php

use App\Models\User;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Password;

it('renders the reset form with the email filled in', function () {
    $this->get(route('password.reset', ['token' => 'any-token', 'email' => 'bisi@example.com']))
        ->assertOk()
        ->assertSee('Choose a new password')
        ->assertSee('bisi@example.com');
});

it('resets the password with a valid token and logs the user in', function () {
    $user = User::factory()->create();
    $token = Password::createToken($user);

    $this->post(route('password.update'), [
        'token' => $token,
        'email' => $user->email,
        'password' => 'new-secret-password',
        'password_confirmation' => 'new-secret-password',
    ])->assertRedirect(route('dashboard'));

    expect(Hash::check('new-secret-password', $user->fresh()->password))->toBeTrue();
    $this->assertAuthenticatedAs($user);
});

it('rejects an invalid token', function () {
    $user = User::factory()->create();

    $this->post(route('password.update'), [
        'token' => 'invalid-token',
        'email' => $user->email,
        'password' => 'new-secret-password',
        'password_confirmation' => 'new-secret-password',
    ])->assertSessionHasErrors(['email' => 'This password reset token is invalid.']);

    expect(Hash::check('password', $user->fresh()->password))->toBeTrue();
    $this->assertGuest();
});
