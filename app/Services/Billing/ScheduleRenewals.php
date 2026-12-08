<?php

namespace App\Services\Billing;

use App\Enums\SubscriptionPlan;
use App\Enums\SubscriptionStatus;
use App\Integrations\Paystack\PaystackClient;
use App\Models\PaystackPlan;
use App\Models\Subscription;
use Carbon\CarbonInterface;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\RequestException;
use RuntimeException;

/**
 * Have Paystack charge the card on file every month for a plan, starting on
 * the given date. Any earlier Paystack subscription is stopped first, so a
 * card is never charged twice; if this then fails, the daily billing check
 * tries again.
 *
 * Used after checkout, for a plan change and to resume a cancelled plan.
 */
class ScheduleRenewals
{
    public function __construct(
        private PaystackClient $paystack,
        private StopPaystackRenewals $stopPaystackRenewals,
    ) {}

    /**
     * @throws RequestException|ConnectionException|RuntimeException
     */
    public function handle(Subscription $subscription, SubscriptionPlan $plan, CarbonInterface $startsAt): void
    {
        $subscription->refresh();

        // Cancelled or expired since this was asked for.
        if ($subscription->status !== SubscriptionStatus::Active) {
            return;
        }

        $planCode = PaystackPlan::codeFor($plan)
            ?? throw new RuntimeException("No Paystack plan for {$plan->value} at {$plan->chargeKobo()} kobo. Run \"php artisan billing:sync-plans\".");

        if ($subscription->paystack_customer_code === null || $subscription->paystack_authorization_code === null) {
            throw new RuntimeException("Subscription {$subscription->ulid} has no card to charge.");
        }

        $this->stopPaystackRenewals->handle($subscription);

        $created = $this->paystack->createSubscription(
            $subscription->paystack_customer_code,
            $planCode,
            $subscription->paystack_authorization_code,
            $startsAt->isFuture() ? $startsAt : now()->addHour(),
        );

        $code = data_get($created, 'subscription_code');

        if (! is_string($code) || $code === '') {
            throw new RuntimeException('Paystack did not return a subscription code.');
        }

        $emailToken = data_get($created, 'email_token') ?? data_get($this->paystack->fetchSubscription($code), 'email_token');

        $subscription->update([
            'paystack_subscription_code' => $code,
            'paystack_email_token' => is_string($emailToken) ? $emailToken : null,
        ]);
    }
}
