<?php

use App\Enums\BusinessRole;
use App\Enums\BusinessType;
use App\Enums\SubscriptionStatus;
use App\Models\Business;
use App\Models\User;
use App\Services\Businesses\CreateBusiness;

beforeEach(function () {
    $this->owner = User::factory()->create();
    $this->createBusiness = fn (string $name = 'Bakare Logistics') => app(CreateBusiness::class)->handle($this->owner, [
        'type' => BusinessType::Business->value,
        'name' => $name,
        'is_professional_services' => false,
        'financial_year_start_month' => 1,
    ]);
});

it('gives an owner’s first business a 14-day free trial', function () {
    $this->freezeSecond();

    $subscription = ($this->createBusiness)()->subscription;

    expect($subscription->status)->toBe(SubscriptionStatus::Trialing)
        ->and($subscription->trial_ends_at->equalTo(now()->addDays(14)))->toBeTrue()
        ->and($subscription->hasAccess())->toBeTrue();
});

it('gives no trial to the owner’s second business', function () {
    ($this->createBusiness)();

    $subscription = ($this->createBusiness)('Bakare Foods')->subscription;

    expect($subscription->status)->toBe(SubscriptionStatus::Expired)
        ->and($subscription->trial_ends_at)->toBeNull()
        ->and($subscription->hasAccess())->toBeFalse();
});

it('counts deleted businesses, so deleting one can’t restart the trial', function () {
    ($this->createBusiness)()->delete();

    expect(($this->createBusiness)('Bakare Foods')->subscription->status)->toBe(SubscriptionStatus::Expired);
});

it('still gives a trial to someone who is only staff or accountant elsewhere', function () {
    Business::factory()->create()->users()->attach($this->owner, ['role' => BusinessRole::Accountant]);

    expect(($this->createBusiness)()->subscription->status)->toBe(SubscriptionStatus::Trialing);
});
