<?php

use App\Enums\AuditEvent;
use App\Enums\SubscriptionPlan;
use App\Enums\SubscriptionStatus;
use App\Jobs\ScheduleSubscriptionRenewals;
use App\Models\AuditLog;
use App\Models\Business;
use App\Models\Subscription;
use App\Models\SubscriptionPayment;
use App\Models\User;
use App\Services\Billing\CompleteCheckout;
use App\Services\Billing\StartCheckout;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Queue;

beforeEach(function () {
    Queue::fake();
    $this->freezeSecond();

    $this->owner = User::factory()->create(['name' => 'Tunde Bakare', 'email' => 'tunde@example.com']);
    $this->business = Business::factory()->withMember($this->owner)->create();
    $this->subscription = Subscription::factory()->for($this->business)->create(['trial_ends_at' => now()->addDays(10)]);
});

/**
 * Have Paystack's verify endpoint report the given transaction for every reference.
 *
 * @param  array<string, mixed>  $overrides
 */
function paystackVerifies(array $overrides = []): void
{
    Http::fake(['api.paystack.co/transaction/verify/*' => fn (Request $request) => Http::response([
        'status' => true,
        'message' => 'Verification successful',
        'data' => paystackTransaction(['reference' => basename($request->url()), ...$overrides]),
    ])]);
}

describe('starting', function () {
    it('records a pending payment and returns Paystack’s checkout page', function () {
        Http::fake(['api.paystack.co/transaction/initialize' => Http::response([
            'status' => true,
            'data' => ['authorization_url' => 'https://checkout.paystack.com/abc123', 'access_code' => 'abc123', 'reference' => 'ignored'],
        ])]);

        $url = app(StartCheckout::class)->handle($this->business, SubscriptionPlan::Starter, $this->owner);

        $payment = SubscriptionPayment::sole();

        expect($url)->toBe('https://checkout.paystack.com/abc123')
            ->and($payment->status)->toBe(SubscriptionPayment::STATUS_PENDING)
            ->and($payment->plan)->toBe(SubscriptionPlan::Starter)
            ->and($payment->amount_kobo)->toBe(750_000)
            ->and($payment->user_id)->toBe($this->owner->id)
            ->and($payment->business_id)->toBe($this->business->id);

        Http::assertSent(fn (Request $request): bool => $request['email'] === 'tunde@example.com'
            && $request['amount'] === 750_000
            && $request['reference'] === $payment->reference
            && $request['channels'] === ['card']
            && $request['callback_url'] === route('billing.callback')
            && $request['metadata']['purpose'] === 'subscription_checkout'
            && $request['metadata']['business'] === $this->business->ulid);
    });

    it('charges VAT on top when it is switched on', function () {
        config(['billing.vat.enabled' => true]);
        Http::fake(['api.paystack.co/transaction/initialize' => Http::response(['status' => true, 'data' => ['authorization_url' => 'https://checkout.paystack.com/x']])]);

        app(StartCheckout::class)->handle($this->business, SubscriptionPlan::Business, $this->owner);

        expect(SubscriptionPayment::sole()->amount_kobo)->toBe(2_687_500);
    });

    it('marks the payment failed when Paystack can’t be reached', function () {
        Http::fake(['api.paystack.co/transaction/initialize' => Http::response(['status' => false, 'message' => 'Invalid key'], 401)]);

        expect(fn () => app(StartCheckout::class)->handle($this->business, SubscriptionPlan::Starter, $this->owner))->toThrow(Exception::class);

        expect(SubscriptionPayment::sole()->status)->toBe(SubscriptionPayment::STATUS_FAILED);
    });
});

describe('completing', function () {
    beforeEach(function () {
        $this->payment = SubscriptionPayment::factory()->for($this->subscription)->create([
            'business_id' => $this->business->id,
            'user_id' => $this->owner->id,
            'plan' => SubscriptionPlan::Business,
            'amount_kobo' => 2_500_000,
        ]);
    });

    it('starts the paid month when the trial ends, so no free days are lost', function () {
        paystackVerifies();

        app(CompleteCheckout::class)->handle($this->payment->reference);

        $subscription = $this->subscription->refresh();

        expect($this->payment->refresh()->isPaid())->toBeTrue()
            ->and($this->payment->card_last4)->toBe('4081')
            ->and($subscription->status)->toBe(SubscriptionStatus::Active)
            ->and($subscription->plan)->toBe(SubscriptionPlan::Business)
            ->and($subscription->current_period_ends_at->equalTo(now()->addDays(10)->addMonthNoOverflow()))->toBeTrue()
            ->and($subscription->paystack_customer_code)->toBe('CUS_owner123')
            ->and($subscription->paystack_authorization_code)->toBe('AUTH_reusable123')
            ->and($subscription->cardLabel())->toBe('Visa ··4081')
            ->and($subscription->card_expires)->toBe('12/2030');

        Queue::assertPushed(ScheduleSubscriptionRenewals::class, fn (ScheduleSubscriptionRenewals $job): bool => $job->subscription->is($subscription)
            && $job->plan === SubscriptionPlan::Business
            && $job->startsAt->equalTo($subscription->current_period_ends_at));
    });

    it('starts the paid month straight away after access has ended', function () {
        $this->subscription->update(['status' => SubscriptionStatus::Expired, 'trial_ends_at' => null]);
        paystackVerifies();

        app(CompleteCheckout::class)->handle($this->payment->reference);

        expect($this->subscription->refresh()->current_period_ends_at->equalTo(now()->addMonthNoOverflow()))->toBeTrue();
    });

    it('keeps only the card’s brand, last four digits and expiry', function () {
        paystackVerifies();

        app(CompleteCheckout::class)->handle($this->payment->reference);

        $stored = json_encode([
            DB::table('subscriptions')->get()->toArray(),
            DB::table('subscription_payments')->get()->toArray(),
            DB::table('audit_logs')->get()->toArray(),
        ]);

        expect($stored)->not->toContain('408408')
            ->not->toContain('SIG_abc')
            ->not->toContain('AUTH_reusable123')
            ->not->toContain('TEST BANK');
    });

    it('records who subscribed in the activity log', function () {
        paystackVerifies();

        app(CompleteCheckout::class)->handle($this->payment->reference);

        $entry = AuditLog::sole();

        expect($entry->event)->toBe(AuditEvent::SubscriptionStarted)
            ->and($entry->business_id)->toBe($this->business->id)
            ->and($entry->description())->toBe('Tunde Bakare subscribed to the Business plan for ₦25,000 a month');
    });

    it('does the work once when the return page and the webhook both arrive', function () {
        paystackVerifies();

        app(CompleteCheckout::class)->handle($this->payment->reference);
        app(CompleteCheckout::class)->handle($this->payment->reference);

        expect(AuditLog::count())->toBe(1);
        Queue::assertPushed(ScheduleSubscriptionRenewals::class, 1);
        Http::assertSentCount(1);
    });

    it('does not unlock the plan when Paystack took a different amount', function () {
        paystackVerifies(['amount' => 100]);

        app(CompleteCheckout::class)->handle($this->payment->reference);

        expect($this->payment->refresh()->status)->toBe(SubscriptionPayment::STATUS_PENDING)
            ->and($this->subscription->refresh()->status)->toBe(SubscriptionStatus::Trialing);
    });

    it('marks a declined card as failed and changes nothing else', function () {
        paystackVerifies(['status' => 'failed']);

        app(CompleteCheckout::class)->handle($this->payment->reference);

        expect($this->payment->refresh()->status)->toBe(SubscriptionPayment::STATUS_FAILED)
            ->and($this->subscription->refresh()->status)->toBe(SubscriptionStatus::Trialing);
        Queue::assertNothingPushed();
    });

    it('leaves an unfinished payment pending', function () {
        paystackVerifies(['status' => 'ongoing']);

        app(CompleteCheckout::class)->handle($this->payment->reference);

        expect($this->payment->refresh()->status)->toBe(SubscriptionPayment::STATUS_PENDING);
    });

    it('does not set up renewals when the card can’t be charged again', function () {
        paystackVerifies(['authorization' => ['reusable' => false]]);

        app(CompleteCheckout::class)->handle($this->payment->reference);

        expect($this->subscription->refresh()->status)->toBe(SubscriptionStatus::Active)
            ->and($this->subscription->paystack_authorization_code)->toBeNull();
        Queue::assertNothingPushed();
    });

    it('ignores references that aren’t ours', function () {
        expect(app(CompleteCheckout::class)->handle('someone-elses-reference'))->toBeNull();

        Http::assertNothingSent();
    });

    it('keeps two businesses with the same owner apart', function () {
        $otherBusiness = Business::factory()->withMember($this->owner)->create();
        $otherSubscription = Subscription::factory()->for($otherBusiness)->expired()->create();
        $otherPayment = SubscriptionPayment::factory()->for($otherSubscription)->create([
            'business_id' => $otherBusiness->id,
            'plan' => SubscriptionPlan::Starter,
            'amount_kobo' => 750_000,
        ]);
        paystackVerifies(['amount' => 750_000]);

        app(CompleteCheckout::class)->handle($otherPayment->reference);

        expect($otherSubscription->refresh()->status)->toBe(SubscriptionStatus::Active)
            ->and($otherSubscription->plan)->toBe(SubscriptionPlan::Starter)
            ->and($this->subscription->refresh()->status)->toBe(SubscriptionStatus::Trialing)
            ->and($this->subscription->plan)->toBeNull();
    });
});
