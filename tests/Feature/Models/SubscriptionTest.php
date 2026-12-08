<?php

use App\Enums\SubscriptionStatus;
use App\Http\Middleware\EnsureBusinessIsSubscribed;
use App\Models\Business;
use App\Models\Subscription;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Route;

it('gives access only while the trial, plan or grace period lasts', function (array $attributes, bool $hasAccess) {
    $subscription = Subscription::factory()->make($attributes);

    expect($subscription->hasAccess())->toBe($hasAccess);
})->with([
    'trial running' => [['status' => SubscriptionStatus::Trialing, 'trial_ends_at' => now()->addHour()], true],
    'trial over' => [['status' => SubscriptionStatus::Trialing, 'trial_ends_at' => now()->subMinute()], false],
    'active' => [['status' => SubscriptionStatus::Active, 'current_period_ends_at' => now()->subDay()], true],
    'payment failed, in grace' => [['status' => SubscriptionStatus::PastDue, 'grace_ends_at' => now()->addDay()], true],
    'payment failed, grace over' => [['status' => SubscriptionStatus::PastDue, 'grace_ends_at' => now()->subMinute()], false],
    'cancelled, paid time left' => [['status' => SubscriptionStatus::Cancelled, 'current_period_ends_at' => now()->addDay()], true],
    'cancelled, month over' => [['status' => SubscriptionStatus::Cancelled, 'current_period_ends_at' => now()->subMinute()], false],
    'expired' => [['status' => SubscriptionStatus::Expired], false],
]);

it('counts trial days left in whole days, rounding up', function () {
    $this->freezeSecond();

    expect(Subscription::factory()->make(['trial_ends_at' => now()->addDays(2)->addHour()])->trialDaysLeft())->toBe(3)
        ->and(Subscription::factory()->active()->make()->trialDaysLeft())->toBeNull();
});

it('encrypts Paystack’s card code and email token, and hides them', function () {
    $subscription = Subscription::factory()->active()->create(['paystack_authorization_code' => 'AUTH_secret', 'paystack_email_token' => 'token_secret']);

    $row = (array) DB::table('subscriptions')->where('id', $subscription->id)->first();

    expect($row['paystack_authorization_code'])->not->toContain('AUTH_secret')
        ->and($row['paystack_email_token'])->not->toContain('token_secret')
        ->and($subscription->refresh()->paystack_authorization_code)->toBe('AUTH_secret')
        ->and($subscription->toArray())->not->toHaveKeys(['paystack_authorization_code', 'paystack_email_token']);
});

describe('subscribed middleware', function () {
    beforeEach(function () {
        Route::middleware(['web', 'auth', 'subscribed'])->post('/_test/b/{business}/work', fn (Business $business) => 'saved');
        $this->owner = User::factory()->create();
        $this->business = Business::factory()->withMember($this->owner)->create();
    });

    it('lets a business with access add work', function () {
        Subscription::factory()->for($this->business)->create();

        $this->actingAs($this->owner)->post("/_test/b/{$this->business->ulid}/work")->assertOk();
    });

    it('asks API callers to pay when access has ended', function () {
        Subscription::factory()->for($this->business)->expired()->create();

        $this->actingAs($this->owner)
            ->postJson("/_test/b/{$this->business->ulid}/work")
            ->assertPaymentRequired()
            ->assertJsonPath('message', 'Your plan has ended. Choose a plan to keep adding new work.');
    });

    it('sends people back to the overview when access has ended', function () {
        Subscription::factory()->for($this->business)->expired()->create();

        $this->actingAs($this->owner)
            ->post("/_test/b/{$this->business->ulid}/work")
            ->assertRedirect(route('businesses.overview', $this->business));
    });

    it('is registered as "subscribed"', function () {
        expect(app('router')->getMiddleware()['subscribed'])->toBe(EnsureBusinessIsSubscribed::class);
    });
});
