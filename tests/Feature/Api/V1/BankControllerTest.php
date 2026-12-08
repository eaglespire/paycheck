<?php

use App\Models\User;

it('returns 401 for a guest', function () {
    $this->getJson(route('api.v1.banks.index'))->assertUnauthorized();
});

it('lists the supported banks from config in order', function () {
    config()->set('banks', [
        'gtbank' => ['name' => 'GTBank', 'statement_import' => true],
        'kuda' => ['name' => 'Kuda', 'statement_import' => false],
    ]);

    $this->actingAs(User::factory()->create())
        ->getJson(route('api.v1.banks.index'))
        ->assertOk()
        ->assertExactJson([
            'data' => [
                ['key' => 'gtbank', 'name' => 'GTBank', 'statement_import' => true],
                ['key' => 'kuda', 'name' => 'Kuda', 'statement_import' => false],
            ],
        ]);
});
