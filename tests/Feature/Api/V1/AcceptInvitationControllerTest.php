<?php

use App\Enums\BusinessRole;
use App\Models\Business;
use App\Models\BusinessInvitation;
use App\Models\User;

beforeEach(function () {
    $this->business = Business::factory()->withMember(User::factory()->create())->create(['name' => 'Bakare Logistics']);
    $this->invitation = BusinessInvitation::factory()->for($this->business)->withToken('the-token')->create([
        'email' => 'bisi@example.com',
        'role' => BusinessRole::Accountant,
    ]);
});

it('adds the invited user with the invited role and uses up the invitation', function () {
    $user = User::factory()->create(['email' => 'Bisi@Example.com']);

    $this->actingAs($user)
        ->postJson(route('api.v1.invitations.accept'), ['token' => 'the-token'])
        ->assertOk()
        ->assertJsonPath('data.id', $this->business->ulid)
        ->assertJsonPath('data.role', 'accountant');

    expect($user->roleIn($this->business))->toBe(BusinessRole::Accountant);
    $this->assertModelMissing($this->invitation);
});

it('verifies the email of an unverified user, since the link was sent to that address', function () {
    $user = User::factory()->unverified()->create(['email' => 'bisi@example.com']);

    $this->actingAs($user)
        ->postJson(route('api.v1.invitations.accept'), ['token' => 'the-token'])
        ->assertOk();

    expect($user->fresh()->hasVerifiedEmail())->toBeTrue();
});

it('refuses a user signed in with a different email address', function () {
    $user = User::factory()->unverified()->create(['email' => 'someone-else@example.com']);

    $this->actingAs($user)
        ->postJson(route('api.v1.invitations.accept'), ['token' => 'the-token'])
        ->assertUnprocessable()
        ->assertJsonValidationErrors(['token' => 'This invitation was sent to a different email address.']);

    expect($user->roleIn($this->business))->toBeNull()
        ->and($user->fresh()->hasVerifiedEmail())->toBeFalse();
    $this->assertModelExists($this->invitation);
});

it('refuses an expired invitation', function () {
    $this->invitation->update(['expires_at' => now()->subMinute()]);
    $user = User::factory()->create(['email' => 'bisi@example.com']);

    $this->actingAs($user)
        ->postJson(route('api.v1.invitations.accept'), ['token' => 'the-token'])
        ->assertUnprocessable()
        ->assertJsonValidationErrors(['token' => 'This invitation is no longer valid. Ask the business owner to send a new one.']);

    expect($user->roleIn($this->business))->toBeNull();
});

it('refuses a token that does not match any invitation', function () {
    $this->actingAs(User::factory()->create(['email' => 'bisi@example.com']))
        ->postJson(route('api.v1.invitations.accept'), ['token' => 'wrong-token'])
        ->assertUnprocessable()
        ->assertJsonValidationErrors('token');
});

it('keeps an existing member’s role when they accept a stale invitation', function () {
    $user = User::factory()->create(['email' => 'bisi@example.com']);
    $this->business->users()->attach($user, ['role' => BusinessRole::Staff]);

    $this->actingAs($user)
        ->postJson(route('api.v1.invitations.accept'), ['token' => 'the-token'])
        ->assertOk()
        ->assertJsonPath('data.role', 'staff');

    $this->assertModelMissing($this->invitation);
});

it('returns 401 for a guest', function () {
    $this->postJson(route('api.v1.invitations.accept'), ['token' => 'the-token'])->assertUnauthorized();
});
