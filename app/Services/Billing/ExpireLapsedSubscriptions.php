<?php

namespace App\Services\Billing;

use App\Enums\AuditEvent;
use App\Enums\SubscriptionStatus;
use App\Jobs\StopSubscriptionRenewals;
use App\Models\Subscription;
use App\Services\Activity\RecordActivity;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;

/**
 * Mark subscriptions whose access has run out as expired: trials that ended,
 * grace periods after failed payments, and cancelled plans whose paid month
 * is over. Access already ends on time without this; it keeps the status
 * and activity log right.
 */
class ExpireLapsedSubscriptions
{
    public function __construct(private RecordActivity $recordActivity) {}

    /**
     * @return int How many subscriptions expired.
     */
    public function handle(): int
    {
        $now = now();
        $expired = 0;

        $lapsed = [
            'free trial' => fn (Builder $query) => $query->where('status', SubscriptionStatus::Trialing)->where('trial_ends_at', '<=', $now),
            'grace period' => fn (Builder $query) => $query->where('status', SubscriptionStatus::PastDue)->where('grace_ends_at', '<=', $now),
            'subscription' => fn (Builder $query) => $query->where('status', SubscriptionStatus::Cancelled)->where('current_period_ends_at', '<=', $now),
        ];

        foreach ($lapsed as $what => $scope) {
            Subscription::query()->tap($scope)->with('business')->chunkById(100, function ($subscriptions) use ($what, &$expired): void {
                foreach ($subscriptions as $subscription) {
                    $this->expire($subscription, $what);
                    $expired++;
                }
            });
        }

        return $expired;
    }

    private function expire(Subscription $subscription, string $what): void
    {
        DB::transaction(function () use ($subscription, $what): void {
            $subscription->update(['status' => SubscriptionStatus::Expired, 'next_plan' => null, 'grace_ends_at' => null]);

            $this->recordActivity->handle(AuditEvent::SubscriptionExpired, $subscription->business, $subscription, ['what' => __($what)]);

            // Stop Paystack retrying a card that kept failing.
            if ($subscription->paystack_subscription_code !== null) {
                StopSubscriptionRenewals::dispatch($subscription)->afterCommit();
            }
        });
    }
}
