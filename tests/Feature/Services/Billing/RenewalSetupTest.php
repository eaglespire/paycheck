<?php

use App\Enums\SubscriptionPlan;
use App\Enums\SubscriptionStatus;
use App\Jobs\ScheduleSubscriptionRenewals;
use App\Models\Business;
use App\Models\PaystackPlan;
use App\Models\Subscription;
use App\Models\User;
use App\Services\Billing\CancelSubscription;
use App\Services\Billing\ChangePlan;
use App\Services\Billing\ResumeSubscription;
use App\Services\Billing\ScheduleRenewals;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Queue;

beforeEach(function () {
    $this->freezeSecond();

    PaystackPlan::create(['plan' => SubscriptionPlan::Business, 'amount_kobo' => 2_500_000, 'interval' => 'monthly', 'mode' => 'test', 'paystack_plan_code' => 'PLN_business']);
    PaystackPlan::create(['plan' => SubscriptionPlan::Starter, 'amount_kobo' => 750_000, 'interval' => 'monthly', 'mode' => 'test', 'paystack_plan_code' => 'PLN_starter']);

    $this->owner = User::factory()->create(['name' => 'Tunde Bakare']);
    $this->business = Business::factory()->withMember($this->owner)->create();
    $this->subscription = Subscription::factory()->for($this->business)->active()->create([
        'paystack_customer_code' => 'CUS_owner123',
        'paystack_authorization_code' => 'AUTH_reusable123',
        'paystack_subscription_code' => null,
        'paystack_email_token' => null,
        'current_period_ends_at' => now()->addDays(20),
    ]);

    $this->paystackCreates = fn () => Http::fake([
        'api.paystack.co/subscription/disable' => Http::response(['status' => true, 'message' => 'Subscription disabled successfully']),
        'api.paystack.co/subscription' => Http::response(['status' => true, 'data' => ['subscription_code' => 'SUB_new', 'email_token' => 'token_new', 'status' => 'active']]),
    ]);
});

describe('setting up renewals', function () {
    it('subscribes the card on file to the Paystack plan from the given date', function () {
        ($this->paystackCreates)();

        app(ScheduleRenewals::class)->handle($this->subscription, SubscriptionPlan::Business, now()->addDays(20));

        expect($this->subscription->refresh()->paystack_subscription_code)->toBe('SUB_new')
            ->and($this->subscription->paystack_email_token)->toBe('token_new');

        Http::assertSent(fn (Request $request): bool => $request->url() === 'https://api.paystack.co/subscription'
            && $request['customer'] === 'CUS_owner123'
            && $request['plan'] === 'PLN_business'
            && $request['authorization'] === 'AUTH_reusable123'
            && $request['start_date'] === now()->addDays(20)->toIso8601String());
    });

    it('stops the old Paystack subscription before starting the new one, so the card is never charged twice', function () {
        $this->subscription->update(['paystack_subscription_code' => 'SUB_old', 'paystack_email_token' => 'token_old']);
        ($this->paystackCreates)();

        app(ScheduleRenewals::class)->handle($this->subscription, SubscriptionPlan::Starter, now()->addDays(20));

        $sent = Http::recorded()->map(fn (array $pair): string => $pair[0]->url())->all();

        expect($sent)->toBe(['https://api.paystack.co/subscription/disable', 'https://api.paystack.co/subscription']);
        Http::assertSent(fn (Request $request): bool => $request->url() === 'https://api.paystack.co/subscription/disable'
            && $request['code'] === 'SUB_old'
            && $request['token'] === 'token_old');
    });

    it('carries on when Paystack says the old subscription had already stopped', function () {
        $this->subscription->update(['paystack_subscription_code' => 'SUB_old', 'paystack_email_token' => 'token_old']);
        Http::fake([
            'api.paystack.co/subscription/disable' => Http::response(['status' => false, 'message' => 'Subscription with code not found or already inactive'], 404),
            'api.paystack.co/subscription' => Http::response(['status' => true, 'data' => ['subscription_code' => 'SUB_new', 'email_token' => 'token_new']]),
        ]);

        app(ScheduleRenewals::class)->handle($this->subscription, SubscriptionPlan::Business, now()->addDays(20));

        expect($this->subscription->refresh()->paystack_subscription_code)->toBe('SUB_new');
    });

    it('keeps the old code when Paystack can’t stop it, and creates nothing', function () {
        $this->subscription->update(['paystack_subscription_code' => 'SUB_old', 'paystack_email_token' => 'token_old']);
        Http::fake(['api.paystack.co/subscription/disable' => Http::response(['status' => false], 500)]);

        expect(fn () => app(ScheduleRenewals::class)->handle($this->subscription, SubscriptionPlan::Business, now()->addDays(20)))->toThrow(Exception::class);

        expect($this->subscription->refresh()->paystack_subscription_code)->toBe('SUB_old')
            ->and($this->subscription->paystack_email_token)->toBe('token_old');
        Http::assertNotSent(fn (Request $request): bool => $request->url() === 'https://api.paystack.co/subscription');
    });

    it('does nothing when the subscription was cancelled in the meantime', function () {
        Http::fake();
        $this->subscription->update(['status' => SubscriptionStatus::Cancelled]);

        app(ScheduleRenewals::class)->handle($this->subscription, SubscriptionPlan::Business, now()->addDays(20));

        Http::assertNothingSent();
    });

    it('fails loudly when the Paystack plans haven’t been created', function () {
        Http::fake();
        PaystackPlan::query()->delete();

        expect(fn () => app(ScheduleRenewals::class)->handle($this->subscription, SubscriptionPlan::Business, now()->addDays(20)))
            ->toThrow(RuntimeException::class, 'billing:sync-plans');
    });
});

describe('owner actions', function () {
    it('cancels: Paystack stops charging and access runs to the end of the month', function () {
        $this->subscription->update(['paystack_subscription_code' => 'SUB_current', 'paystack_email_token' => 'token_current']);
        Http::fake(['api.paystack.co/subscription/disable' => Http::response(['status' => true])]);

        app(CancelSubscription::class)->handle($this->subscription, $this->owner);

        expect($this->subscription->refresh()->status)->toBe(SubscriptionStatus::Cancelled)
            ->and($this->subscription->paystack_subscription_code)->toBeNull()
            ->and($this->subscription->hasAccess())->toBeTrue()
            ->and($this->subscription->business->auditLogs()->sole()->description())
            ->toBe('Tunde Bakare cancelled the subscription; it ends on '.now()->addDays(20)->setTimezone('Africa/Lagos')->translatedFormat('j F Y'));
    });

    it('doesn’t mark the subscription cancelled when Paystack can’t be told', function () {
        $this->subscription->update(['paystack_subscription_code' => 'SUB_current', 'paystack_email_token' => 'token_current']);
        Http::fake(['api.paystack.co/subscription/disable' => Http::failedConnection()]);

        expect(fn () => app(CancelSubscription::class)->handle($this->subscription, $this->owner))->toThrow(Exception::class);

        expect($this->subscription->refresh()->status)->toBe(SubscriptionStatus::Active)
            ->and($this->subscription->paystack_subscription_code)->toBe('SUB_current');
    });

    it('resumes: renewals start again when the paid month ends', function () {
        Queue::fake();
        $this->subscription->update(['status' => SubscriptionStatus::Cancelled, 'cancelled_at' => now()]);

        app(ResumeSubscription::class)->handle($this->subscription, $this->owner);

        expect($this->subscription->refresh()->status)->toBe(SubscriptionStatus::Active)
            ->and($this->subscription->cancelled_at)->toBeNull();
        Queue::assertPushed(ScheduleSubscriptionRenewals::class, fn (ScheduleSubscriptionRenewals $job): bool => $job->plan === SubscriptionPlan::Business
            && $job->startsAt->equalTo(now()->addDays(20)));
    });

    it('changes plan from the next billing date', function () {
        Queue::fake();

        app(ChangePlan::class)->handle($this->subscription, SubscriptionPlan::Starter, $this->owner);

        expect($this->subscription->refresh()->plan)->toBe(SubscriptionPlan::Business)
            ->and($this->subscription->next_plan)->toBe(SubscriptionPlan::Starter);
        Queue::assertPushed(ScheduleSubscriptionRenewals::class, fn (ScheduleSubscriptionRenewals $job): bool => $job->plan === SubscriptionPlan::Starter
            && $job->startsAt->equalTo(now()->addDays(20)));
    });

    it('undoes a scheduled switch when the current plan is chosen again', function () {
        Queue::fake();
        $this->subscription->update(['next_plan' => SubscriptionPlan::Starter]);

        app(ChangePlan::class)->handle($this->subscription, SubscriptionPlan::Business, $this->owner);

        expect($this->subscription->refresh()->next_plan)->toBeNull();
        Queue::assertPushed(ScheduleSubscriptionRenewals::class, fn (ScheduleSubscriptionRenewals $job): bool => $job->plan === SubscriptionPlan::Business);
    });
});
