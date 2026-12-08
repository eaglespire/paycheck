<?php

namespace App\Services\Billing;

use App\Enums\AuditEvent;
use App\Enums\SubscriptionStatus;
use App\Integrations\Paystack\PaystackClient;
use App\Jobs\ScheduleSubscriptionRenewals;
use App\Models\Subscription;
use App\Services\Activity\RecordActivity;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\Date;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Throwable;

/**
 * Catch up with Paystack when a webhook went missing or a background job
 * failed, so an active subscription never stays active without being paid,
 * or loses access when it was.
 */
class ReconcileSubscriptions
{
    /**
     * How long after a billing date to wait for Paystack's webhook before asking.
     */
    private const WEBHOOK_WAIT_HOURS = 12;

    public function __construct(
        private PaystackClient $paystack,
        private RecordActivity $recordActivity,
        private RecordFailedPayment $recordFailedPayment,
    ) {}

    /**
     * @return int How many subscriptions were checked.
     */
    public function handle(): int
    {
        $this->retryMissingRenewals();

        $checked = 0;

        Subscription::query()
            ->where('status', SubscriptionStatus::Active)
            ->where('current_period_ends_at', '<=', now()->subHours(self::WEBHOOK_WAIT_HOURS))
            ->with('business')
            ->chunkById(50, function ($subscriptions) use (&$checked): void {
                foreach ($subscriptions as $subscription) {
                    try {
                        $this->reconcile($subscription);
                    } catch (Throwable $exception) {
                        Log::warning('Could not reconcile a subscription with Paystack.', ['subscription' => $subscription->ulid, 'error' => $exception->getMessage()]);
                    }

                    $checked++;
                }
            });

        return $checked;
    }

    /**
     * Set up renewals again for paid subscriptions whose background job gave up.
     */
    private function retryMissingRenewals(): void
    {
        Subscription::query()
            ->where('status', SubscriptionStatus::Active)
            ->whereNull('paystack_subscription_code')
            ->whereNotNull('paystack_authorization_code')
            ->where('current_period_ends_at', '>', now())
            ->where('updated_at', '<=', now()->subHour())
            ->each(function (Subscription $subscription): void {
                $plan = $subscription->next_plan ?? $subscription->plan;

                if ($plan !== null && $subscription->current_period_ends_at !== null) {
                    ScheduleSubscriptionRenewals::dispatch($subscription, $plan, CarbonImmutable::instance($subscription->current_period_ends_at));
                }
            });
    }

    private function reconcile(Subscription $subscription): void
    {
        if ($subscription->paystack_subscription_code === null) {
            $this->markUnpaid($subscription);

            return;
        }

        $remote = $this->paystack->fetchSubscription($subscription->paystack_subscription_code);
        $status = data_get($remote, 'status');
        $nextPaymentDate = data_get($remote, 'next_payment_date');
        $nextPaymentAt = is_string($nextPaymentDate) ? Date::parse($nextPaymentDate) : null;

        // Paystack charged the card, but its webhook never reached us.
        if ($status === 'active' && $nextPaymentAt !== null && $subscription->current_period_ends_at !== null && $nextPaymentAt->isAfter($subscription->current_period_ends_at)) {
            $this->extend($subscription, $nextPaymentAt);

            return;
        }

        if (in_array($status, ['attention', 'non-renewing', 'cancelled', 'complete', 'completed'], true)) {
            $this->markUnpaid($subscription);
        }
    }

    private function extend(Subscription $subscription, CarbonImmutable $periodEndsAt): void
    {
        $plan = $subscription->next_plan ?? $subscription->plan;

        DB::transaction(function () use ($subscription, $plan, $periodEndsAt): void {
            $subscription->update(['plan' => $plan, 'next_plan' => null, 'current_period_ends_at' => $periodEndsAt, 'grace_ends_at' => null]);

            if ($plan !== null) {
                $this->recordActivity->handle(AuditEvent::SubscriptionRenewed, $subscription->business, $subscription, [
                    'plan' => $plan->label(),
                    'amount' => $plan::formatKobo($plan->chargeKobo()),
                ]);
            }
        });
    }

    /**
     * Treat the renewal as failed: the grace period starts and the owner is emailed.
     */
    private function markUnpaid(Subscription $subscription): void
    {
        $this->recordFailedPayment->forSubscription($subscription);
    }
}
