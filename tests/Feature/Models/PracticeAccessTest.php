<?php

use App\Enums\BusinessRole;
use App\Models\Business;
use App\Models\Subscription;
use App\Models\User;

beforeEach(function () {
    $this->practiceOwner = User::factory()->create();
    $this->practiceStaff = User::factory()->create();
    $this->practice = Business::factory()->practice()->withMember($this->practiceOwner)->create();
    $this->practice->users()->attach($this->practiceStaff, ['role' => BusinessRole::Staff]);

    $this->clientOwner = User::factory()->create();
    $this->client = Business::factory()->withMember($this->clientOwner)->create(['practice_id' => $this->practice->id]);
});

describe('roleIn', function () {
    it('makes every member of the practice an accountant in its clients', function () {
        expect($this->practiceOwner->roleIn($this->client))->toBe(BusinessRole::Accountant)
            ->and($this->practiceStaff->roleIn($this->client))->toBe(BusinessRole::Accountant);
    });

    it('keeps a higher direct role', function () {
        $this->client->users()->attach($this->practiceOwner->id, ['role' => BusinessRole::Owner]);
        $this->client->users()->detach($this->clientOwner);

        expect($this->practiceOwner->roleIn($this->client))->toBe(BusinessRole::Owner);
    });

    it('raises a direct staff role to accountant', function () {
        $this->client->users()->attach($this->practiceStaff, ['role' => BusinessRole::Staff]);

        expect($this->practiceStaff->roleIn($this->client))->toBe(BusinessRole::Accountant);
    });

    it('gives nothing to people outside the practice', function () {
        expect(User::factory()->create()->roleIn($this->client))->toBeNull();
    });

    it('gives nothing once the client leaves the practice', function () {
        $this->client->forceFill(['practice_id' => null])->save();

        expect($this->practiceStaff->roleIn($this->client))->toBeNull();
    });

    it('gives the client’s people nothing in the practice', function () {
        expect($this->clientOwner->roleIn($this->practice))->toBeNull();
    });
});

it('lists the clients of every practice a user belongs to', function () {
    $otherClient = Business::factory()->create();

    expect($this->practiceStaff->practiceClients()->pluck('id')->all())->toBe([$this->client->id])
        ->and($this->clientOwner->practiceClients()->exists())->toBeFalse()
        ->and($otherClient->practice_id)->toBeNull();
});

describe('hasActiveSubscription', function () {
    it('is covered by the practice’s plan', function () {
        Subscription::factory()->for($this->client)->expired()->create();
        Subscription::factory()->for($this->practice)->active()->create();

        expect($this->client->fresh()->hasActiveSubscription())->toBeTrue()
            ->and($this->client->fresh()->isCoveredByPractice())->toBeTrue();
    });

    it('is not covered when the practice’s plan has lapsed', function () {
        Subscription::factory()->for($this->client)->expired()->create();
        Subscription::factory()->for($this->practice)->expired()->create();

        expect($this->client->fresh()->hasActiveSubscription())->toBeFalse();
    });

    it('still counts the client’s own plan', function () {
        Subscription::factory()->for($this->client)->active()->create();
        Subscription::factory()->for($this->practice)->expired()->create();

        expect($this->client->fresh()->hasActiveSubscription())->toBeTrue()
            ->and($this->client->fresh()->isCoveredByPractice())->toBeFalse();
    });
});
