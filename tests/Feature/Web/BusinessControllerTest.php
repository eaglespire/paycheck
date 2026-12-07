<?php

use App\Models\User;
use Illuminate\Support\Js;

it('redirects a guest to the login form', function () {
    $this->get(route('businesses.create'))->assertRedirect(route('login'));
});

it('renders the add-business form that submits to the API', function () {
    $this->actingAs(User::factory()->create())
        ->get(route('businesses.create'))
        ->assertOk()
        ->assertSee('Add your business')
        ->assertSee(Js::from(route('api.v1.businesses.store'))->toHtml(), escape: false);
});

it('pre-selects the account type chosen on the dashboard', function () {
    $this->actingAs(User::factory()->create())
        ->get(route('businesses.create', ['type' => 'practice']))
        ->assertOk()
        ->assertSee("type: 'practice'", escape: false)
        ->assertSee('is_professional_services: true', escape: false);
});

it('falls back to a business account for an unknown type', function () {
    $this->actingAs(User::factory()->create())
        ->get(route('businesses.create', ['type' => 'nonsense']))
        ->assertOk()
        ->assertSee("type: 'business'", escape: false);
});
