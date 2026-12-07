<?php

use App\Enums\BusinessRole;
use App\Models\Business;
use App\Models\User;

beforeEach(function () {
    $this->owner = User::factory()->create(['name' => 'Tunde Bakare']);
    $this->staff = User::factory()->create(['name' => 'Amaka Obi']);
    $this->business = Business::factory()->withMember($this->owner)->create();
    $this->business->users()->attach($this->staff, ['role' => BusinessRole::Staff]);
});

describe('index', function () {
    it('lists the team with the owner first, for any member', function () {
        $accountant = User::factory()->create(['name' => 'Chidi Eze']);
        $this->business->users()->attach($accountant, ['role' => BusinessRole::Accountant]);

        $this->actingAs($this->staff)
            ->getJson(route('api.v1.businesses.members.index', $this->business))
            ->assertOk()
            ->assertJsonCount(3, 'data')
            ->assertJsonPath('data.0.id', $this->owner->ulid)
            ->assertJsonPath('data.0.role', 'owner')
            ->assertJsonPath('data.1.name', 'Amaka Obi')
            ->assertJsonPath('data.2.name', 'Chidi Eze')
            ->assertJsonPath('data.2.role', 'accountant');
    });

    it('hides the business from outsiders', function () {
        $this->actingAs(User::factory()->create())
            ->getJson(route('api.v1.businesses.members.index', $this->business))
            ->assertNotFound();
    });
});

describe('update', function () {
    it('lets the owner change a member’s role', function () {
        $this->actingAs($this->owner)
            ->patchJson(route('api.v1.businesses.members.update', [$this->business, $this->staff]), ['role' => 'accountant'])
            ->assertOk()
            ->assertJsonPath('data.role', 'accountant');

        expect($this->staff->roleIn($this->business))->toBe(BusinessRole::Accountant);
    });

    it('does not let the owner hand out ownership', function () {
        $this->actingAs($this->owner)
            ->patchJson(route('api.v1.businesses.members.update', [$this->business, $this->staff]), ['role' => 'owner'])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['role' => 'Choose Staff or Accountant.']);
    });

    it('does not let the owner change their own role', function () {
        $this->actingAs($this->owner)
            ->patchJson(route('api.v1.businesses.members.update', [$this->business, $this->owner]), ['role' => 'staff'])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['role' => 'The owner’s role cannot be changed.']);

        expect($this->owner->roleIn($this->business))->toBe(BusinessRole::Owner);
    });

    it('refuses staff', function () {
        $this->actingAs($this->staff)
            ->patchJson(route('api.v1.businesses.members.update', [$this->business, $this->staff]), ['role' => 'accountant'])
            ->assertForbidden();

        expect($this->staff->roleIn($this->business))->toBe(BusinessRole::Staff);
    });

    it('returns 404 for someone who is not in this business', function () {
        $stranger = User::factory()->create();

        $this->actingAs($this->owner)
            ->patchJson(route('api.v1.businesses.members.update', [$this->business, $stranger]), ['role' => 'staff'])
            ->assertNotFound();
    });
});

describe('destroy', function () {
    it('lets the owner remove a member without a password prompt', function () {
        $this->actingAs($this->owner)
            ->deleteJson(route('api.v1.businesses.members.destroy', [$this->business, $this->staff]))
            ->assertNoContent();

        expect($this->staff->roleIn($this->business))->toBeNull();
    });

    it('lets a member leave after confirming their password', function () {
        $this->actingAs($this->staff)
            ->deleteJson(route('api.v1.businesses.members.destroy', [$this->business, $this->staff]), ['password' => 'password'])
            ->assertNoContent();

        expect($this->staff->roleIn($this->business))->toBeNull();
    });

    it('keeps a member who leaves without their password', function () {
        $this->actingAs($this->staff)
            ->deleteJson(route('api.v1.businesses.members.destroy', [$this->business, $this->staff]))
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['password' => 'Enter your password to leave the business.']);

        expect($this->staff->roleIn($this->business))->toBe(BusinessRole::Staff);
    });

    it('keeps a member who enters the wrong password', function () {
        $this->actingAs($this->staff)
            ->deleteJson(route('api.v1.businesses.members.destroy', [$this->business, $this->staff]), ['password' => 'wrong-password'])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['password' => 'That password is incorrect.']);

        expect($this->staff->roleIn($this->business))->toBe(BusinessRole::Staff);
    });

    it('limits password attempts when leaving', function () {
        foreach (range(1, 6) as $attempt) {
            $this->actingAs($this->staff)
                ->deleteJson(route('api.v1.businesses.members.destroy', [$this->business, $this->staff]), ['password' => 'wrong-password'])
                ->assertUnprocessable();
        }

        $this->actingAs($this->staff)
            ->deleteJson(route('api.v1.businesses.members.destroy', [$this->business, $this->staff]), ['password' => 'password'])
            ->assertTooManyRequests();
    });

    it('does not let the owner leave', function () {
        $this->actingAs($this->owner)
            ->deleteJson(route('api.v1.businesses.members.destroy', [$this->business, $this->owner]), ['password' => 'password'])
            ->assertForbidden()
            ->assertJsonPath('message', 'The owner cannot leave the business.');

        expect($this->owner->roleIn($this->business))->toBe(BusinessRole::Owner);
    });

    it('does not let staff remove other people', function () {
        $this->actingAs($this->staff)
            ->deleteJson(route('api.v1.businesses.members.destroy', [$this->business, $this->owner]))
            ->assertForbidden();

        expect($this->owner->roleIn($this->business))->toBe(BusinessRole::Owner);
    });
});
