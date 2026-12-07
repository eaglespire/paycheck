<?php

use App\Enums\BusinessRole;
use App\Models\Business;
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

it('greets a user without a business by first name and links to add one', function () {
    $user = User::factory()->create(['name' => 'Tunde Bakare']);

    $this->actingAs($user)
        ->get(route('dashboard'))
        ->assertOk()
        ->assertSee('Welcome, Tunde')
        ->assertDontSee('Welcome, Tunde Bakare')
        ->assertSee(route('businesses.create', ['type' => 'business']))
        ->assertSee(route('businesses.create', ['type' => 'practice']));
});

it('sends a user with businesses to the one they joined most recently', function () {
    $user = User::factory()->create();
    Business::factory()->withMember($user)->create();
    $this->travel(1)->minutes();
    $latest = Business::factory()->withMember($user, BusinessRole::Staff)->create();
    Business::factory()->withMember(User::factory()->create())->create();

    $this->actingAs($user)
        ->get(route('dashboard'))
        ->assertRedirect(route('businesses.overview', $latest));
});
