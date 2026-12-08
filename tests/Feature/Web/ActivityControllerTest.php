<?php

use App\Enums\BusinessRole;
use App\Models\AuditLog;
use App\Models\Business;
use App\Models\User;

it('shows the owner the business’s activity grouped by day, in Lagos time', function () {
    $this->travelTo('2026-12-08 12:00:00');
    $owner = User::factory()->create();
    $business = Business::factory()->withMember($owner)->create();
    $actor = User::factory()->create(['name' => 'Tunde Bakare']);
    AuditLog::factory()->for($business)->for($actor, 'actor')->at('2026-12-06 08:00:00')->create(['properties' => ['label' => 'Moniepoint ··5678']]);
    AuditLog::factory()->for($business)->for($actor, 'actor')->at('2026-12-08 09:15:00')->create(['properties' => ['label' => 'GTBank ··6789'], 'ip_address' => '102.89.1.10']);
    AuditLog::factory()->create(['properties' => ['label' => 'Someone Else ··0000']]);

    $this->actingAs($owner)
        ->get(route('businesses.activity', $business))
        ->assertOk()
        ->assertSeeInOrder(['Today', 'Tunde Bakare added GTBank ··6789', 'Chrome on macOS · 102.89.1.10', '10:15', 'Sunday 6 December 2026', 'Tunde Bakare added Moniepoint ··5678'])
        ->assertDontSee('Someone Else');
});

it('shows an empty state when nothing has happened yet', function () {
    $owner = User::factory()->create();
    $business = Business::factory()->withMember($owner)->create();

    $this->actingAs($owner)
        ->get(route('businesses.activity', $business))
        ->assertOk()
        ->assertSee('No activity yet');
});

it('links to the page from the sidebar for the owner and accountant only', function (BusinessRole $role, bool $sees) {
    $user = User::factory()->create();
    $business = Business::factory()->withMember($user, $role)->create();

    $response = $this->actingAs($user)->get(route('businesses.overview', $business));

    $sees
        ? $response->assertSee(route('businesses.activity', $business))
        : $response->assertDontSee(route('businesses.activity', $business));
})->with([
    'owner' => [BusinessRole::Owner, true],
    'accountant' => [BusinessRole::Accountant, true],
    'staff' => [BusinessRole::Staff, false],
]);

it('returns 403 to staff and 404 to outsiders', function () {
    $staff = User::factory()->create();
    $business = Business::factory()->withMember($staff, BusinessRole::Staff)->create();

    $this->actingAs($staff)->get(route('businesses.activity', $business))->assertForbidden();
    $this->actingAs(User::factory()->create())->get(route('businesses.activity', $business))->assertNotFound();
});
