<?php

namespace App\Services\Billing;

use App\Enums\AuditEvent;
use App\Enums\SubscriptionStatus;
use App\Models\Subscription;
use App\Models\User;
use App\Services\Activity\RecordActivity;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\RequestException;
use Illuminate\Support\Facades\DB;
use RuntimeException;

/**
 * Stop a subscription renewing. The business keeps full access until the end
 * of the month it paid for. Paystack is told first, so nothing is marked
 * cancelled while the card could still be charged.
 */
class CancelSubscription
{
    public function __construct(
        private StopPaystackRenewals $stopPaystackRenewals,
        private RecordActivity $recordActivity,
    ) {}

    /**
     * @throws RequestException|ConnectionException|RuntimeException
     */
    public function handle(Subscription $subscription, User $actor): Subscription
    {
        $this->stopPaystackRenewals->handle($subscription);

        return DB::transaction(function () use ($subscription, $actor): Subscription {
            $subscription->update([
                'status' => SubscriptionStatus::Cancelled,
                'cancelled_at' => now(),
                'next_plan' => null,
                'grace_ends_at' => null,
            ]);

            $this->recordActivity->handle(AuditEvent::SubscriptionCancelled, $subscription->business, $subscription, [
                'date' => Subscription::formatDate($subscription->current_period_ends_at),
            ], $actor);

            return $subscription;
        });
    }
}
