<?php

use App\Enums\BusinessRole;
use App\Models\Business;
use App\Models\BusinessInvitation;
use App\Models\User;
use App\Notifications\Auth\QueuedVerifyEmail;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Js;

beforeEach(function () {
    $this->business = Business::factory()
        ->withMember(User::factory()->create(['name' => 'Tunde Bakare']))
        ->create(['name' => 'Bakare Logistics']);

    $this->invitation = BusinessInvitation::factory()->for($this->business)->withToken('the-token')->create([
        'email' => 'bisi@example.com',
        'role' => BusinessRole::Accountant,
        'invited_by_id' => $this->business->users()->sole()->id,
    ]);
});

it('asks a guest to sign up or log in, and remembers the link for afterwards', function () {
    $this->get(route('invitations.show', 'the-token'))
        ->assertOk()
        ->assertSee('Join Bakare Logistics')
        ->assertSee('Tunde Bakare has invited you')
        ->assertSee('You’ll join as Accountant', escape: false)
        ->assertSee(route('register', ['email' => 'bisi@example.com']), escape: false)
        ->assertSessionHas('url.intended', route('invitations.show', 'the-token'));
});

it('joins a guest to the business as soon as they sign up with the invited email', function () {
    Notification::fake();
    $this->get(route('invitations.show', 'the-token'));

    $this->post(route('register'), [
        'name' => 'Bisi Adeyemi',
        'email' => 'Bisi@Example.com',
        'password' => 'secret-password',
        'password_confirmation' => 'secret-password',
    ])
        ->assertRedirect(route('businesses.overview', $this->business))
        ->assertSessionHas('toast', 'Welcome to Bakare Logistics.')
        ->assertSessionMissing('url.intended');

    $user = User::where('email', 'Bisi@Example.com')->sole();

    expect($user->roleIn($this->business))->toBe(BusinessRole::Accountant)
        ->and($user->hasVerifiedEmail())->toBeTrue();
    $this->assertModelMissing($this->invitation);
    Notification::assertNothingSentTo($user);
});

it('sends the usual verification email when a guest signs up with a different email', function () {
    Notification::fake();
    $this->get(route('invitations.show', 'the-token'));

    $this->post(route('register'), [
        'name' => 'Bisi Adeyemi',
        'email' => 'bisi.personal@example.com',
        'password' => 'secret-password',
        'password_confirmation' => 'secret-password',
    ])->assertRedirect(route('invitations.show', 'the-token'));

    $user = User::where('email', 'bisi.personal@example.com')->sole();

    expect($user->roleIn($this->business))->toBeNull()
        ->and($user->hasVerifiedEmail())->toBeFalse();
    $this->assertModelExists($this->invitation);
    Notification::assertSentTo($user, QueuedVerifyEmail::class);
});

it('does not join anyone to a business that cancelled the invitation before they signed up', function () {
    Notification::fake();
    $this->get(route('invitations.show', 'the-token'));
    $this->invitation->delete();

    $this->post(route('register'), [
        'name' => 'Bisi Adeyemi',
        'email' => 'bisi@example.com',
        'password' => 'secret-password',
        'password_confirmation' => 'secret-password',
    ]);

    $user = User::where('email', 'bisi@example.com')->sole();

    expect($user->roleIn($this->business))->toBeNull()
        ->and($user->hasVerifiedEmail())->toBeFalse();
    Notification::assertSentTo($user, QueuedVerifyEmail::class);
});

it('prefills the sign-up form with the invited email', function () {
    $this->get(route('register', ['email' => 'bisi@example.com']))
        ->assertSee('value="bisi@example.com"', escape: false);
});

it('lets the invited user accept, even before verifying their email', function () {
    $this->actingAs(User::factory()->unverified()->create(['email' => 'bisi@example.com']))
        ->get(route('invitations.show', 'the-token'))
        ->assertOk()
        ->assertSee('Accept invitation')
        ->assertSee(Js::from(route('api.v1.invitations.accept'))->toHtml(), escape: false);
});

it('tells a user signed in with another email to switch accounts', function () {
    $this->actingAs(User::factory()->create(['email' => 'someone-else@example.com']))
        ->get(route('invitations.show', 'the-token'))
        ->assertOk()
        ->assertSee('this invitation was sent to bisi@example.com')
        ->assertDontSee('Accept invitation');
});

it('sends an existing member straight to the business', function () {
    $user = User::factory()->create(['email' => 'bisi@example.com']);
    $this->business->users()->attach($user, ['role' => BusinessRole::Staff]);

    $this->actingAs($user)
        ->get(route('invitations.show', 'the-token'))
        ->assertOk()
        ->assertSee('You’re already a member of Bakare Logistics.', escape: false)
        ->assertSee(route('businesses.overview', $this->business));
});

it('explains that an expired invitation needs replacing', function () {
    $this->invitation->update(['expires_at' => now()->subMinute()]);

    $this->get(route('invitations.show', 'the-token'))
        ->assertStatus(410)
        ->assertSee('This invitation has expired');
});

it('returns 404 for an unknown or cancelled link', function () {
    $this->get(route('invitations.show', 'not-a-real-token'))
        ->assertNotFound()
        ->assertSee('This invitation isn’t valid', escape: false);
});
