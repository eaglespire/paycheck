<?php

use App\Models\User;

it('redirects a guest to the login form', function () {
    $this->get(route('dashboard'))
        ->assertRedirect(route('login'));
});

it('redirects an unverified user to the verification notice', function () {
    $this->actingAs(User::factory()->unverified()->create())
        ->get(route('dashboard'))
        ->assertRedirect(route('verification.notice'));
});

it('greets a verified user by their first name', function () {
    $user = User::factory()->create(['name' => 'Tunde Bakare']);

    $this->actingAs($user)
        ->get(route('dashboard'))
        ->assertOk()
        ->assertSee('Welcome, Tunde')
        ->assertDontSee('Welcome, Tunde Bakare');
});
