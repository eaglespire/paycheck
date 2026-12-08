<?php

use App\Enums\AuditEvent;
use App\Enums\SubscriptionPlan;
use App\Enums\SubscriptionStatus;
use App\Jobs\ScheduleSubscriptionRenewals;
use App\Jobs\StopSubscriptionRenewals;
use App\Models\AuditLog;
use App\Models\Business;
use App\Models\PaystackPlan;
use App\Models\Subscription;
use App\Models\User;
use App\Notifications\SubscriptionPaymentFailed;
use App\Notifications\TrialEndingSoon;
use Illuminate\Console\Scheduling\Event;
use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Queue;

beforeEach(function () {
    Notification::fake();
    Queue::fake();
    $this->freezeSecond();

    $this->owner = User::factory()->create();
    $this->business = Business::factory()->withMember($this->owner)->create();
});

it('runs every morning', function () {
    $event = collect(app(Schedule::class)->events())->first(fn (Event $event): bool => str_contains((string) $event->command, 'billing:check'));

    expect($event)->not->toBeNull()
        ->and($event->expression)->toBe('0 6 * * *')
        ->and($event->timezone)->toBe('Africa/Lagos');
});

describe('trial reminders', function () {
    it('emails the owner once, three days before the trial ends', function () {
        $subscription = Subscription::factory()->for($this->business)->create(['trial_ends_at' => now()->addDays(3)]);

        $this->artisan('billing:check')->assertSuccessful();
        $this->artisan('billing:check')->assertSuccessful();

        Notification::assertSentToTimes($this->owner, TrialEndingSoon::class, 1);
        expect($subscription->refresh()->trial_reminder_sent_at)->not->toBeNull();
    });

    it('waits until the trial is nearly over', function () {
        Subscription::factory()->for($this->business)->create(['trial_ends_at' => now()->addDays(4)]);

        $this->artisan('billing:check')->assertSuccessful();

        Notification::assertNothingSent();
    });
});

describe('expiry', function () {
    it('expires a trial that has ended', function () {
        $subscription = Subscription::factory()->for($this->business)->create(['trial_ends_at' => now()->subMinute()]);

        $this->artisan('billing:check')->assertSuccessful();

        expect($subscription->refresh()->status)->toBe(SubscriptionStatus::Expired)
            ->and(AuditLog::sole()->description())->toBe('The free trial ended, so the business is now read-only');
    });

    it('expires a failed renewal after its grace period and stops Paystack retrying', function () {
        $subscription = Subscription::factory()->for($this->business)->pastDue()->create(['grace_ends_at' => now()->subMinute()]);

        $this->artisan('billing:check')->assertSuccessful();

        expect($subscription->refresh()->status)->toBe(SubscriptionStatus::Expired);
        Queue::assertPushed(StopSubscriptionRenewals::class, fn (StopSubscriptionRenewals $job): bool => $job->subscription->is($subscription));
    });

    it('expires a cancelled plan once its paid month is over', function () {
        $subscription = Subscription::factory()->for($this->business)->cancelled()->create(['current_period_ends_at' => now()->subMinute()]);

        $this->artisan('billing:check')->assertSuccessful();

        expect($subscription->refresh()->status)->toBe(SubscriptionStatus::Expired);
    });

    it('leaves subscriptions with time left alone', function () {
        Subscription::factory()->for($this->business)->cancelled()->create(['current_period_ends_at' => now()->addDay()]);
        Subscription::factory()->for(Business::factory())->pastDue()->create(['grace_ends_at' => now()->addDay()]);
        Subscription::factory()->for(Business::factory())->create(['trial_ends_at' => now()->addDays(5)]);

        $this->artisan('billing:check')->assertSuccessful();

        expect(Subscription::query()->where('status', SubscriptionStatus::Expired)->count())->toBe(0);
    });
});

describe('catching up with Paystack', function () {
    it('moves the billing date on when Paystack charged but the webhook never came', function () {
        $subscription = Subscription::factory()->for($this->business)->active()->create([
            'paystack_subscription_code' => 'SUB_current',
            'current_period_ends_at' => now()->subDay(),
        ]);
        Http::fake(['api.paystack.co/subscription/SUB_current' => Http::response(['status' => true, 'data' => [
            'status' => 'active',
            'next_payment_date' => now()->addMonth()->subDay()->toIso8601String(),
        ]])]);

        $this->artisan('billing:check')->assertSuccessful();

        expect($subscription->refresh()->status)->toBe(SubscriptionStatus::Active)
            ->and($subscription->current_period_ends_at->equalTo(now()->addMonth()->subDay()))->toBeTrue()
            ->and(AuditLog::sole()->event)->toBe(AuditEvent::SubscriptionRenewed);
    });

    it('starts the grace period when Paystack couldn’t charge the card', function () {
        $subscription = Subscription::factory()->for($this->business)->active()->create([
            'paystack_subscription_code' => 'SUB_current',
            'current_period_ends_at' => now()->subDay(),
        ]);
        Http::fake(['api.paystack.co/subscription/SUB_current' => Http::response(['status' => true, 'data' => ['status' => 'attention']])]);

        $this->artisan('billing:check')->assertSuccessful();

        expect($subscription->refresh()->status)->toBe(SubscriptionStatus::PastDue);
        Notification::assertSentTo($this->owner, SubscriptionPaymentFailed::class);
    });

    it('waits half a day for Paystack’s webhook before asking', function () {
        Http::fake();
        Subscription::factory()->for($this->business)->active()->create(['current_period_ends_at' => now()->subHours(2)]);

        $this->artisan('billing:check')->assertSuccessful();

        Http::assertNothingSent();
    });

    it('tries again to set up renewals that never got set up', function () {
        $subscription = Subscription::factory()->for($this->business)->active(SubscriptionPlan::Starter)->create([
            'paystack_subscription_code' => null,
            'current_period_ends_at' => now()->addDays(25),
        ]);
        $subscription->forceFill(['updated_at' => now()->subHours(2)])->saveQuietly();

        $this->artisan('billing:check')->assertSuccessful();

        Queue::assertPushed(ScheduleSubscriptionRenewals::class, fn (ScheduleSubscriptionRenewals $job): bool => $job->subscription->is($subscription)
            && $job->plan === SubscriptionPlan::Starter);
    });
});

describe('syncing plans', function () {
    it('creates a Paystack plan for each plan businesses can choose, once', function () {
        Http::fake(['api.paystack.co/plan' => Http::sequence()
            ->push(['status' => true, 'data' => ['plan_code' => 'PLN_starter']])
            ->push(['status' => true, 'data' => ['plan_code' => 'PLN_business']])]);

        $this->artisan('billing:sync-plans')->assertSuccessful();
        $this->artisan('billing:sync-plans')->assertSuccessful();

        expect(PaystackPlan::codeFor(SubscriptionPlan::Starter))->toBe('PLN_starter')
            ->and(PaystackPlan::codeFor(SubscriptionPlan::Business))->toBe('PLN_business')
            ->and(PaystackPlan::codeFor(SubscriptionPlan::Compliance))->toBeNull();
        Http::assertSentCount(2);
    });

    it('makes a new Paystack plan when the price changes', function () {
        PaystackPlan::create(['plan' => SubscriptionPlan::Starter, 'amount_kobo' => 750_000, 'interval' => 'monthly', 'mode' => 'test', 'paystack_plan_code' => 'PLN_starter']);
        PaystackPlan::create(['plan' => SubscriptionPlan::Business, 'amount_kobo' => 2_500_000, 'interval' => 'monthly', 'mode' => 'test', 'paystack_plan_code' => 'PLN_business']);
        config(['plans.plans.starter.amount_kobo' => 900_000]);
        Http::fake(['api.paystack.co/plan' => Http::response(['status' => true, 'data' => ['plan_code' => 'PLN_starter_9000']])]);

        $this->artisan('billing:sync-plans')->assertSuccessful();

        expect(PaystackPlan::codeFor(SubscriptionPlan::Starter))->toBe('PLN_starter_9000');
        Http::assertSent(fn ($request): bool => $request['amount'] === 900_000);
    });
});
