<?php

use App\Enums\BusinessRole;
use App\Models\AuditLog;
use App\Models\Business;
use App\Models\User;

it('lists the business’s activity, newest first, to the owner or the accountant', function (BusinessRole $role) {
    $user = User::factory()->create();
    $business = Business::factory()->withMember($user, $role)->create();
    $actor = User::factory()->create(['name' => 'Tunde Bakare']);
    $older = AuditLog::factory()->for($business)->for($actor, 'actor')->create(['properties' => ['label' => 'GTBank ··6789']]);
    $newer = AuditLog::factory()->for($business)->bySystem()->create();
    AuditLog::factory()->create();
    AuditLog::factory()->create(['business_id' => null]);

    $this->actingAs($user)
        ->getJson(route('api.v1.businesses.activity.index', $business))
        ->assertOk()
        ->assertJsonCount(2, 'data')
        ->assertJsonPath('data.0.id', $newer->ulid)
        ->assertJsonPath('data.0.actor', null)
        ->assertJsonPath('data.1', [
            'id' => $older->ulid,
            'event' => 'bank_account.added',
            'description' => 'Tunde Bakare added GTBank ··6789',
            'actor' => ['id' => $actor->ulid, 'name' => 'Tunde Bakare'],
            'ip_address' => $older->ip_address,
            'user_agent' => $older->user_agent,
            'created_at' => $older->created_at->toIso8601String(),
        ]);
})->with([
    'owner' => BusinessRole::Owner,
    'accountant' => BusinessRole::Accountant,
]);

it('pages through older entries with a cursor', function () {
    $owner = User::factory()->create();
    $business = Business::factory()->withMember($owner)->create();
    $entries = AuditLog::factory()->for($business)->count(27)->create();

    $firstPage = $this->actingAs($owner)->getJson(route('api.v1.businesses.activity.index', $business))
        ->assertJsonCount(25, 'data');

    $this->getJson(route('api.v1.businesses.activity.index', [$business, 'cursor' => $firstPage->json('meta.next_cursor')]))
        ->assertJsonCount(2, 'data')
        ->assertJsonPath('data.1.id', $entries->first()->ulid);
});

it('returns 403 for staff, 404 for outsiders and 401 for guests', function () {
    $staff = User::factory()->create();
    $business = Business::factory()->withMember($staff, BusinessRole::Staff)->create();

    $this->getJson(route('api.v1.businesses.activity.index', $business))->assertUnauthorized();

    $this->actingAs($staff)->getJson(route('api.v1.businesses.activity.index', $business))
        ->assertForbidden()
        ->assertJsonPath('message', 'Only the owner or the accountant can see activity.');

    $this->actingAs(User::factory()->create())->getJson(route('api.v1.businesses.activity.index', $business))
        ->assertNotFound();
});
