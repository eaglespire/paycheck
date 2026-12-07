<?php

use App\Enums\BusinessRole;
use App\Models\Business;
use App\Models\BusinessInvitation;
use App\Models\User;
use Illuminate\Support\Js;

beforeEach(function () {
    $this->owner = User::factory()->create(['name' => 'Tunde Bakare']);
    $this->staff = User::factory()->create(['name' => 'Amaka Obi']);
    $this->business = Business::factory()->withMember($this->owner)->create();
    $this->business->users()->attach($this->staff, ['role' => BusinessRole::Staff]);
    BusinessInvitation::factory()->for($this->business)->create(['email' => 'pending@example.com']);
});

it('shows the owner the team, pending invitations and the invite form', function () {
    $this->actingAs($this->owner)
        ->get(route('businesses.team', $this->business))
        ->assertOk()
        ->assertSeeInOrder(['Tunde Bakare', 'Amaka Obi'])
        ->assertSee('pending@example.com')
        ->assertSee('Invite someone')
        ->assertSee(Js::from(route('api.v1.businesses.invitations.store', $this->business))->toHtml(), escape: false);
});

it('shows staff the team without invitations or controls', function () {
    $this->actingAs($this->staff)
        ->get(route('businesses.team', $this->business))
        ->assertOk()
        ->assertSee('Tunde Bakare')
        ->assertSee('Ask Tunde Bakare, the owner, to invite them.')
        ->assertSee('Enter your password to confirm')
        ->assertDontSee('pending@example.com')
        ->assertDontSee('Invite someone');
});

it('returns 404 to a user who does not belong to the business', function () {
    $this->actingAs(User::factory()->create())
        ->get(route('businesses.team', $this->business))
        ->assertNotFound();
});

it('links to the team page from the sidebar', function () {
    $this->actingAs($this->staff)
        ->get(route('businesses.overview', $this->business))
        ->assertSee(route('businesses.team', $this->business));
});

it('opens the invite dialog straight away when linked with ?invite=1', function () {
    $this->actingAs($this->owner)
        ->get(route('businesses.team', [$this->business, 'invite' => 1]))
        ->assertSee('inviting: true', escape: false);

    $this->actingAs($this->owner)
        ->get(route('businesses.team', $this->business))
        ->assertSee('inviting: false', escape: false);
});

it('never opens the invite dialog for staff', function () {
    $this->actingAs($this->staff)
        ->get(route('businesses.team', [$this->business, 'invite' => 1]))
        ->assertDontSee('Invite someone to');
});

it('shows how long ago each member joined', function () {
    $this->travel(-3)->days();
    $business = Business::factory()->withMember($owner = User::factory()->create())->create();
    $this->travelBack();

    $this->actingAs($owner)
        ->get(route('businesses.team', $business))
        ->assertSee('3 days ago');
});
