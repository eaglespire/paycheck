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
