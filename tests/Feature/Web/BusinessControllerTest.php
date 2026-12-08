<?php

use App\Models\User;
use Illuminate\Support\Js;

it('redirects a guest to the login form', function () {
    $this->get(route('businesses.create'))->assertRedirect(route('login'));
});

it('renders the add-business form with the type picker when no type was chosen', function () {
    $this->actingAs(User::factory()->create())
        ->get(route('businesses.create'))
        ->assertOk()
        ->assertSee('Add your business')
        ->assertSee('What kind of account is this?')
        ->assertDontSee('Not right?')
        ->assertSee(Js::from(route('api.v1.businesses.store'))->toHtml(), escape: false);
});

it('sets up an accounting firm without asking the type again', function () {
    $this->actingAs(User::factory()->create())
        ->get(route('businesses.create', ['type' => 'practice']))
        ->assertOk()
        ->assertSee('Set up your accounting firm')
        ->assertSee('Firm name')
        ->assertSee('Create firm')
        ->assertSee('Not right?')
        ->assertDontSee('What kind of account is this?')
        ->assertSee("type: 'practice'", escape: false)
        ->assertSee('is_professional_services: true', escape: false);
});

it('sets up a business without asking the type again', function () {
    $this->actingAs(User::factory()->create())
        ->get(route('businesses.create', ['type' => 'business']))
        ->assertOk()
        ->assertSee('Add your business')
        ->assertSee('Business name')
        ->assertSee('Do you mainly sell professional services?')
        ->assertSee('Not right?')
        ->assertDontSee('What kind of account is this?')
        ->assertSee("type: 'business'", escape: false);
});

it('shows the type picker for an unknown type', function () {
    $this->actingAs(User::factory()->create())
        ->get(route('businesses.create', ['type' => 'nonsense']))
        ->assertOk()
        ->assertSee('What kind of account is this?')
        ->assertSee("type: 'business'", escape: false);
});
