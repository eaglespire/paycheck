<?php

use App\Enums\BusinessRole;
use App\Models\Business;
use App\Models\User;

it('shows the business overview to a member', function () {
    $user = User::factory()->create();
    $business = Business::factory()->withMember($user, BusinessRole::Staff)->create(['name' => 'Bakare Logistics']);

    $this->actingAs($user)
        ->get(route('businesses.overview', $business))
        ->assertOk()
        ->assertSee('Bakare Logistics')
        ->assertSee('Staff');
});

it('returns 404 to a user who does not belong to the business', function () {
    $business = Business::factory()->withMember(User::factory()->create())->create();

    $this->actingAs(User::factory()->create())
        ->get(route('businesses.overview', $business))
        ->assertNotFound();
});

it('lists only the user’s own businesses in the switcher', function () {
    $user = User::factory()->create();
    $business = Business::factory()->withMember($user)->create(['name' => 'Alpha Stores']);
    Business::factory()->withMember($user, BusinessRole::Accountant)->create(['name' => 'Beta Foods']);
    Business::factory()->withMember(User::factory()->create())->create(['name' => 'Gamma Pharmacy']);

    $this->actingAs($user)
        ->get(route('businesses.overview', $business))
        ->assertOk()
        ->assertSee('Beta Foods')
        ->assertDontSee('Gamma Pharmacy');
});

it('shows the setup checklist to the owner', function () {
    $owner = User::factory()->create();
    $business = Business::factory()->withMember($owner)->create();

    $this->actingAs($owner)
        ->get(route('businesses.overview', $business))
        ->assertOk()
        ->assertSee('Get set up');
});

it('hides the setup checklist from staff and accountants', function (BusinessRole $role) {
    $user = User::factory()->create();
    $business = Business::factory()->withMember($user, $role)->create();

    $this->actingAs($user)
        ->get(route('businesses.overview', $business))
        ->assertOk()
        ->assertSee('Business details')
        ->assertDontSee('Get set up');
})->with([BusinessRole::Staff, BusinessRole::Accountant]);
