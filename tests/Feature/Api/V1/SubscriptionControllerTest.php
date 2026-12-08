<?php

use App\Enums\BusinessRole;
use App\Enums\SubscriptionPlan;
use App\Enums\SubscriptionStatus;
use App\Jobs\ScheduleSubscriptionRenewals;
use App\Models\Business;
use App\Models\PaystackPlan;
use App\Models\Subscription;
use App\Models\SubscriptionPayment;
use App\Models\User;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Queue;

beforeEach(function () {
    $this->owner = User::factory()->create();
    $this->staff = User::factory()->create();
    $this->accountant = User::factory()->create();
    $this->business = Business::factory()->withMember($this->owner)->create();
    $this->business->users()->attach($this->staff, ['role' => BusinessRole::Staff]);
    $this->business->users()->attach($this->accountant, ['role' => BusinessRole::Accountant]);
    $this->subscription = Subscription::factory()->for($this->business)->create();

    PaystackPlan::create(['plan' => SubscriptionPlan::Starter, 'amount_kobo' => 750_000, 'interval' => 'monthly', 'mode' => 'test', 'paystack_plan_code' => 'PLN_starter']);
    PaystackPlan::create(['plan' => SubscriptionPlan::Business, 'amount_kobo' => 2_500_000, 'interval' => 'monthly', 'mode' => 'test', 'paystack_plan_code' => 'PLN_business']);
});

describe('access', function () {
    it('shows the owner the subscription without any card codes', function () {
        $this->subscription->update(Subscription::factory()->active()->raw(['business_id' => $this->business->id]));

        $response = $this->actingAs($this->owner)
            ->getJson(route('api.v1.businesses.subscription.show', $this->business))
            ->assertOk()
            ->assertJsonPath('data.status', 'active')
            ->assertJsonPath('data.plan.id', 'business')
            ->assertJsonPath('data.plan.amount_kobo', 2_500_000)
            ->assertJsonPath('data.card', ['brand' => 'visa', 'last4' => '4081', 'expires' => '12/2030'])
            ->assertJsonPath('data.can.cancel', true);

        expect($response->content())->not->toContain('AUTH_')
            ->not->toContain('paystack');
    });

    it('refuses staff and the accountant: only the owner pays', function (string $member) {
        $this->actingAs($this->{$member})
            ->getJson(route('api.v1.businesses.subscription.show', $this->business))
            ->assertForbidden();

        $this->actingAs($this->{$member})
            ->postJson(route('api.v1.businesses.subscription.checkout', $this->business), ['plan' => 'starter'])
            ->assertForbidden();
    })->with(['staff', 'accountant']);

    it('hides the business from outsiders', function () {
        $this->actingAs(User::factory()->create())
            ->getJson(route('api.v1.businesses.subscription.show', $this->business))
            ->assertNotFound();
    });

    it('lists the plans on sale', function () {
        $this->actingAs($this->staff)
            ->getJson(route('api.v1.plans.index'))
            ->assertOk()
            ->assertJsonCount(2, 'data')
            ->assertJsonPath('data.0.id', 'starter')
            ->assertJsonPath('data.0.amount_kobo', 750_000)
            ->assertJsonPath('data.1.id', 'business');
    });

    it('lists payments newest first, leaving out unfinished checkouts', function () {
        $first = SubscriptionPayment::factory()->for($this->subscription)->paid()->create(['business_id' => $this->business->id]);
        $second = SubscriptionPayment::factory()->for($this->subscription)->paid()->renewal()->create(['business_id' => $this->business->id]);
        SubscriptionPayment::factory()->for($this->subscription)->create(['business_id' => $this->business->id]);

        $this->actingAs($this->owner)
            ->getJson(route('api.v1.businesses.subscription.payments', $this->business))
            ->assertOk()
            ->assertJsonCount(2, 'data')
            ->assertJsonPath('data.0.id', $second->ulid)
            ->assertJsonPath('data.0.purpose', 'renewal')
            ->assertJsonPath('data.1.id', $first->ulid);
    });
});

describe('checkout', function () {
    it('returns Paystack’s checkout page', function () {
        Http::fake(['api.paystack.co/transaction/initialize' => Http::response(['status' => true, 'data' => ['authorization_url' => 'https://checkout.paystack.com/abc']])]);

        $this->actingAs($this->owner)
            ->postJson(route('api.v1.businesses.subscription.checkout', $this->business), ['plan' => 'starter'])
            ->assertCreated()
            ->assertJsonPath('data.checkout_url', 'https://checkout.paystack.com/abc');
    });

    it('only sells plans that are available', function () {
        $this->actingAs($this->owner)
            ->postJson(route('api.v1.businesses.subscription.checkout', $this->business), ['plan' => 'compliance'])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['plan' => 'Choose one of the plans shown.']);
    });

    it('waits until the Paystack plan exists', function () {
        PaystackPlan::query()->where('plan', SubscriptionPlan::Starter)->delete();

        $this->actingAs($this->owner)
            ->postJson(route('api.v1.businesses.subscription.checkout', $this->business), ['plan' => 'starter'])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['plan' => 'This plan can’t be bought just yet. Please try again later.']);
    });

    it('sends a business already paying to Change plan instead', function () {
        $this->subscription->update(['status' => SubscriptionStatus::Active, 'plan' => SubscriptionPlan::Business, 'current_period_ends_at' => now()->addWeek()]);

        $this->actingAs($this->owner)
            ->postJson(route('api.v1.businesses.subscription.checkout', $this->business), ['plan' => 'starter'])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['plan' => 'You already have a plan. To switch, use Change plan instead.']);
    });

    it('explains when Paystack can’t be reached', function () {
        Http::fake(['api.paystack.co/transaction/initialize' => Http::failedConnection()]);

        $this->actingAs($this->owner)
            ->postJson(route('api.v1.businesses.subscription.checkout', $this->business), ['plan' => 'starter'])
            ->assertServiceUnavailable()
            ->assertJsonPath('message', 'We couldn’t reach our payment provider. Please try again in a few minutes.');
    });
});

describe('changing plan', function () {
    beforeEach(function () {
        Queue::fake();
        $this->subscription->update(Subscription::factory()->active()->raw(['business_id' => $this->business->id]));
    });

    it('switches from the next billing date', function () {
        $this->actingAs($this->owner)
            ->postJson(route('api.v1.businesses.subscription.change-plan', $this->business), ['plan' => 'starter'])
            ->assertOk()
            ->assertJsonPath('data.plan.id', 'business')
            ->assertJsonPath('data.next_plan.id', 'starter');

        Queue::assertPushed(ScheduleSubscriptionRenewals::class);
    });

    it('refuses the plan already in use', function () {
        $this->actingAs($this->owner)
            ->postJson(route('api.v1.businesses.subscription.change-plan', $this->business), ['plan' => 'business'])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['plan' => 'You’re already on the Business plan.']);
    });

    it('needs an active subscription', function () {
        $this->subscription->update(['status' => SubscriptionStatus::Cancelled]);

        $this->actingAs($this->owner)
            ->postJson(route('api.v1.businesses.subscription.change-plan', $this->business), ['plan' => 'starter'])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['plan' => 'You can change plan while your subscription is active.']);
    });
});

describe('cancelling', function () {
    beforeEach(function () {
        $this->subscription->update(Subscription::factory()->active()->raw(['business_id' => $this->business->id]));
    });

    it('needs the owner’s password', function () {
        $this->actingAs($this->owner)
            ->postJson(route('api.v1.businesses.subscription.cancel', $this->business), ['password' => 'wrong-password'])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['password' => 'That password is incorrect.']);

        expect($this->subscription->refresh()->status)->toBe(SubscriptionStatus::Active);
    });

    it('cancels with the right password', function () {
        Http::fake(['api.paystack.co/subscription/disable' => Http::response(['status' => true])]);

        $this->actingAs($this->owner)
            ->postJson(route('api.v1.businesses.subscription.cancel', $this->business), ['password' => 'password'])
            ->assertOk()
            ->assertJsonPath('data.status', 'cancelled')
            ->assertJsonPath('data.has_access', true)
            ->assertJsonPath('data.can.resume', true);
    });

    it('is rate limited', function () {
        foreach (range(1, 6) as $attempt) {
            $this->actingAs($this->owner)->postJson(route('api.v1.businesses.subscription.cancel', $this->business), ['password' => 'wrong-password']);
        }

        $this->actingAs($this->owner)
            ->postJson(route('api.v1.businesses.subscription.cancel', $this->business), ['password' => 'wrong-password'])
            ->assertTooManyRequests();
    });

    it('says when Paystack can’t be reached, and leaves the subscription as it was', function () {
        Http::fake(['api.paystack.co/subscription/disable' => Http::response(['status' => false], 500)]);

        $this->actingAs($this->owner)
            ->postJson(route('api.v1.businesses.subscription.cancel', $this->business), ['password' => 'password'])
            ->assertServiceUnavailable();

        expect($this->subscription->refresh()->status)->toBe(SubscriptionStatus::Active);
    });
});

describe('resuming and the card', function () {
    it('resumes a cancelled subscription with paid time left', function () {
        Queue::fake();
        $this->subscription->update(Subscription::factory()->cancelled()->raw(['business_id' => $this->business->id]));

        $this->actingAs($this->owner)
            ->postJson(route('api.v1.businesses.subscription.resume', $this->business))
            ->assertOk()
            ->assertJsonPath('data.status', 'active');
    });

    it('has nothing to resume during a trial', function () {
        $this->actingAs($this->owner)
            ->postJson(route('api.v1.businesses.subscription.resume', $this->business))
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['subscription' => 'There’s no cancelled plan to resume.']);
    });

    it('returns Paystack’s page for changing the card', function () {
        $this->subscription->update(Subscription::factory()->active()->raw(['business_id' => $this->business->id, 'paystack_subscription_code' => 'SUB_current']));
        Http::fake(['api.paystack.co/subscription/SUB_current/manage/link' => Http::response(['status' => true, 'data' => ['link' => 'https://paystack.com/manage/subscriptions/abc']])]);

        $this->actingAs($this->owner)
            ->postJson(route('api.v1.businesses.subscription.card-link', $this->business))
            ->assertOk()
            ->assertJsonPath('data.url', 'https://paystack.com/manage/subscriptions/abc');
    });
});
