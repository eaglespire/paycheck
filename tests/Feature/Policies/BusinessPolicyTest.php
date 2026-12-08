<?php

use App\Enums\BusinessRole;
use App\Models\Business;
use App\Models\User;
use Illuminate\Support\Facades\Gate;

/**
 * Every role against every ability. "outsider" is a user with no membership.
 */
test('the business policy grants each role the right abilities', function (?BusinessRole $role, string $ability, bool $allowed) {
    $user = User::factory()->create();
    $business = $role
        ? Business::factory()->withMember($user, $role)->create()
        : Business::factory()->create();

    expect(Gate::forUser($user)->allows($ability, $business))->toBe($allowed);
})->with([
    'owner can view' => [BusinessRole::Owner, 'view', true],
    'owner can update' => [BusinessRole::Owner, 'update', true],
    'owner can delete' => [BusinessRole::Owner, 'delete', true],
    'staff can view' => [BusinessRole::Staff, 'view', true],
    'staff cannot update' => [BusinessRole::Staff, 'update', false],
    'staff cannot delete' => [BusinessRole::Staff, 'delete', false],
    'accountant can view' => [BusinessRole::Accountant, 'view', true],
    'accountant cannot update' => [BusinessRole::Accountant, 'update', false],
    'accountant cannot delete' => [BusinessRole::Accountant, 'delete', false],
    'owner can manage members' => [BusinessRole::Owner, 'manageMembers', true],
    'staff cannot manage members' => [BusinessRole::Staff, 'manageMembers', false],
    'accountant cannot manage members' => [BusinessRole::Accountant, 'manageMembers', false],
    'owner cannot leave' => [BusinessRole::Owner, 'leave', false],
    'staff can leave' => [BusinessRole::Staff, 'leave', true],
    'accountant can leave' => [BusinessRole::Accountant, 'leave', true],
    'owner can manage bank accounts' => [BusinessRole::Owner, 'manageBankAccounts', true],
    'staff cannot manage bank accounts' => [BusinessRole::Staff, 'manageBankAccounts', false],
    'accountant can manage bank accounts' => [BusinessRole::Accountant, 'manageBankAccounts', true],
    'outsider cannot view' => [null, 'view', false],
    'outsider cannot update' => [null, 'update', false],
    'outsider cannot delete' => [null, 'delete', false],
    'outsider cannot manage members' => [null, 'manageMembers', false],
    'outsider cannot leave' => [null, 'leave', false],
    'outsider cannot manage bank accounts' => [null, 'manageBankAccounts', false],
]);

test('outsiders are refused with a 404 so the business stays hidden', function (string $ability) {
    $business = Business::factory()->create();

    expect(Gate::forUser(User::factory()->create())->inspect($ability, $business)->status())->toBe(404);
})->with(['view', 'update', 'delete', 'manageMembers', 'leave', 'manageBankAccounts']);

test('members without permission are refused with a 403', function () {
    $user = User::factory()->create();
    $business = Business::factory()->withMember($user, BusinessRole::Staff)->create();

    $response = Gate::forUser($user)->inspect('update', $business);

    expect($response->status())->toBeNull()
        ->and($response->message())->toBe('Only the business owner can do this.');
});
