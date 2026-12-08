<?php

use App\Models\User;

it('returns 401 when no token is provided', function () {
    $this->getJson(route('api.v1.user.show'))
        ->assertUnauthorized();
});

it('returns 401 when the token is invalid', function () {
    $this->withToken('1|not-a-real-token')
        ->getJson(route('api.v1.user.show'))
        ->assertUnauthorized();
});

it('returns 401 when the token belongs to a deleted user', function () {
    $user = User::factory()->create();
    $plainTextToken = $user->createToken('test-device')->plainTextToken;

    $user->delete();

    $this->withToken($plainTextToken)
        ->getJson(route('api.v1.user.show'))
        ->assertUnauthorized();
});

it('returns the token owner without exposing internal fields', function () {
    $user = User::factory()->create();
    $plainTextToken = $user->createToken('test-device')->plainTextToken;

    $this->withToken($plainTextToken)
        ->getJson(route('api.v1.user.show'))
        ->assertOk()
        ->assertExactJson([
            'data' => [
                'name' => $user->name,
                'email' => $user->email,
                'email_verified_at' => $user->email_verified_at->toIso8601String(),
            ],
        ]);
});
