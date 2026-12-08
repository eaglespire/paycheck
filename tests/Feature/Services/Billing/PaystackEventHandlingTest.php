<?php

use App\Enums\AuditEvent;
use App\Enums\SubscriptionPlan;
use App\Enums\SubscriptionStatus;
use App\Jobs\ProcessPaystackEvent;
use App\Models\AuditLog;
use App\Models\Business;
use App\Models\PaystackEvent;
use App\Models\Subscription;
use App\Models\SubscriptionPayment;
use App\Models\User;
use App\Notifications\SubscriptionPaymentFailed;
use App\Services\Billing\HandlePaystackEvent;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Queue;

beforeEach(function () {
    Notification::fake();
    Queue::fake();
    $this->freezeSecond();

    $this->owner = User::factory()->create();
    $this->business = Business::factory()->withMember($this->owner)->create();
    $this->subscription = Subscription::factory()->for($this->business)->active(SubscriptionPlan::Business)->create([
        'paystack_subscription_code' => 'SUB_current',
        'current_period_ends_at' => now(),
    ]);

    $this->process = function (string $event, array $data): PaystackEvent {
        $paystackEvent = PaystackEvent::factory()->withPayload(['event' => $event, 'data' => $data])->create();

        (new ProcessPaystackEvent($paystackEvent))->handle(app(HandlePaystackEvent::class));

        return $paystackEvent->refresh();
    };
});

/**
 * The data of a Paystack invoice webhook for a subscription.
 *
 * @param  array<string, mixed>  $overrides
 * @return array<string, mixed>
 */
function paystackInvoice(array $overrides = []): array
{
    return array_replace_recursive([
        'invoice_code' => 'INV_1',
        'amount' => 2_500_000,
        'paid' => true,
        'paid_at' => now()->toIso8601String(),
        'status' => 'success',
        'subscription' => [
            'subscription_code' => 'SUB_current',
            'status' => 'active',
            'next_payment_date' => now()->addMonth()->toIso8601String(),
        ],
        'transaction' => ['reference' => 'renewal-ref-1', 'status' => 'success', 'amount' => 2_500_000],
        'authorization' => ['last4' => '4081', 'brand' => 'visa', 'reusable' => true, 'authorization_code' => 'AUTH_reusable123', 'exp_month' => '12', 'exp_year' => '2030'],
    ], $overrides);
}

describe('renewals', function () {
    it('records the payment and moves the billing date on a month', function () {
        $event = ($this->process)('invoice.update', paystackInvoice());

        $payment = SubscriptionPayment::sole();

        expect($event->processed_at)->not->toBeNull()
            ->and($event->attempts)->toBe(1)
            ->and($payment->purpose)->toBe(SubscriptionPayment::PURPOSE_RENEWAL)
            ->and($payment->isPaid())->toBeTrue()
            ->and($payment->amount_kobo)->toBe(2_500_000)
            ->and($payment->reference)->toBe('renewal-ref-1')
            ->and($this->subscription->refresh()->current_period_ends_at->equalTo(now()->addMonth()))->toBeTrue()
            ->and(AuditLog::sole()->description())->toBe('The Business plan renewed for ₦25,000');
    });

    it('records each charge once, however often Paystack reports it', function () {
        ($this->process)('invoice.create', paystackInvoice());
        ($this->process)('invoice.update', paystackInvoice(['status' => 'success', 'description' => 'updated']));

        expect(SubscriptionPayment::count())->toBe(1)
            ->and(AuditLog::count())->toBe(1);
    });

    it('waits for invoices that aren’t paid yet', function () {
        ($this->process)('invoice.create', paystackInvoice(['paid' => false]));

        expect(SubscriptionPayment::count())->toBe(0);
    });

    it('moves onto the new plan at its first renewal', function () {
        $this->subscription->update(['next_plan' => SubscriptionPlan::Starter]);

        ($this->process)('invoice.update', paystackInvoice(['amount' => 750_000]));

        expect($this->subscription->refresh()->plan)->toBe(SubscriptionPlan::Starter)
            ->and($this->subscription->next_plan)->toBeNull()
            ->and(AuditLog::query()->pluck('event')->all())->toBe([AuditEvent::SubscriptionRenewed, AuditEvent::SubscriptionPlanChanged]);
    });

    it('ends the grace period when a retry succeeds', function () {
        $this->subscription->update(['status' => SubscriptionStatus::PastDue, 'grace_ends_at' => now()->addDays(5)]);

        ($this->process)('invoice.update', paystackInvoice());

        expect($this->subscription->refresh()->status)->toBe(SubscriptionStatus::Active)
            ->and($this->subscription->grace_ends_at)->toBeNull();
    });

    it('ignores subscriptions that aren’t current', function () {
        ($this->process)('invoice.update', paystackInvoice(['subscription' => ['subscription_code' => 'SUB_old']]));

        expect(SubscriptionPayment::count())->toBe(0);
    });
});

describe('failed payments', function () {
    it('starts a 7-day grace period and emails the owner', function () {
        ($this->process)('invoice.payment_failed', paystackInvoice(['paid' => false, 'status' => 'failed']));

        $subscription = $this->subscription->refresh();

        expect($subscription->status)->toBe(SubscriptionStatus::PastDue)
            ->and($subscription->grace_ends_at->equalTo(now()->addDays(7)))->toBeTrue()
            ->and($subscription->hasAccess())->toBeTrue()
            ->and(SubscriptionPayment::sole()->status)->toBe(SubscriptionPayment::STATUS_FAILED)
            ->and(AuditLog::sole()->description())->toBe('A ₦25,000 payment for the Business plan failed');

        Notification::assertSentTo($this->owner, SubscriptionPaymentFailed::class);
    });

    it('doesn’t restart the grace period when Paystack’s retries fail too', function () {
        ($this->process)('invoice.payment_failed', paystackInvoice(['paid' => false]));
        $this->travel(2)->days();
        ($this->process)('invoice.payment_failed', paystackInvoice(['paid' => false, 'transaction' => ['reference' => 'renewal-ref-2']]));

        expect($this->subscription->refresh()->grace_ends_at->equalTo(now()->subDays(2)->addDays(7)))->toBeTrue();
        Notification::assertSentToTimes($this->owner, SubscriptionPaymentFailed::class, 1);
    });

    it('ends access when the grace period is over', function () {
        ($this->process)('invoice.payment_failed', paystackInvoice(['paid' => false]));

        $this->travel(7)->days();

        expect($this->subscription->refresh()->hasAccess())->toBeFalse();
    });
});

describe('cancellations on Paystack', function () {
    it('cancels at the end of the paid month', function () {
        $this->subscription->update(['current_period_ends_at' => now()->addDays(12)]);

        ($this->process)('subscription.not_renew', ['subscription_code' => 'SUB_current', 'status' => 'non-renewing']);

        expect($this->subscription->refresh()->status)->toBe(SubscriptionStatus::Cancelled)
            ->and($this->subscription->hasAccess())->toBeTrue()
            ->and(AuditLog::sole()->description())->toStartWith('The subscription was cancelled on Paystack');
    });

    it('leaves a failed renewal to its grace period', function () {
        $this->subscription->update(['status' => SubscriptionStatus::PastDue, 'grace_ends_at' => now()->addDays(3)]);

        ($this->process)('subscription.disable', ['subscription_code' => 'SUB_current', 'status' => 'cancelled']);

        expect($this->subscription->refresh()->status)->toBe(SubscriptionStatus::PastDue);
    });
});

describe('processing', function () {
    it('finishes a checkout from charge.success', function () {
        $payment = SubscriptionPayment::factory()->for($this->subscription)->create(['business_id' => $this->business->id]);
        Http::fake(['api.paystack.co/transaction/verify/*' => Http::response(['status' => true, 'data' => paystackTransaction(['reference' => $payment->reference])])]);

        ($this->process)('charge.success', paystackTransaction(['reference' => $payment->reference]));

        expect($payment->refresh()->isPaid())->toBeTrue();
    });

    it('reads checkout metadata that Paystack sends as a JSON string', function () {
        $payment = SubscriptionPayment::factory()->for($this->subscription)->create(['business_id' => $this->business->id]);
        Http::fake(['api.paystack.co/transaction/verify/*' => Http::response(['status' => true, 'data' => paystackTransaction(['reference' => $payment->reference])])]);

        ($this->process)('charge.success', [...paystackTransaction(['reference' => $payment->reference]), 'metadata' => '{"purpose":"subscription_checkout"}']);

        expect($payment->refresh()->isPaid())->toBeTrue();
    });

    it('ignores charges that aren’t subscription checkouts', function () {
        ($this->process)('charge.success', ['reference' => 'shop-sale-1', 'metadata' => '']);

        Http::assertNothingSent();
    });

    it('marks events we don’t use as processed', function () {
        expect(($this->process)('transfer.success', ['reference' => 'x'])->processed_at)->not->toBeNull();
    });

    it('does nothing with an event already processed', function () {
        $event = ($this->process)('invoice.update', paystackInvoice());

        (new ProcessPaystackEvent($event))->handle(app(HandlePaystackEvent::class));

        expect($event->refresh()->attempts)->toBe(1);
    });

    it('keeps the error and leaves the event to be retried when handling fails', function () {
        $payment = SubscriptionPayment::factory()->for($this->subscription)->create(['business_id' => $this->business->id]);
        Http::fake(['api.paystack.co/transaction/verify/*' => Http::response(['status' => false, 'message' => 'Unauthorized'], 401)]);

        expect(fn () => ($this->process)('charge.success', paystackTransaction(['reference' => $payment->reference])))->toThrow(Exception::class);

        $event = PaystackEvent::sole();

        expect($event->processed_at)->toBeNull()
            ->and($event->attempts)->toBe(1)
            ->and($event->last_error)->not->toBeEmpty();
    });
});
