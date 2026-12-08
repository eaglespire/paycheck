<?php

namespace App\Services\Billing;

use App\Enums\AuditEvent;
use App\Enums\SubscriptionPlan;
use App\Jobs\ScheduleSubscriptionRenewals;
use App\Models\Subscription;
use App\Models\User;
use App\Services\Activity\RecordActivity;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;
use LogicException;

/**
 * Switch to another plan from the next billing date. The current plan runs
 * to the end of the month already paid for, so there is nothing to refund
 * or prorate. Choosing the current plan again undoes a scheduled switch.
 */
class ChangePlan
{
    public function __construct(private RecordActivity $recordActivity) {}

    public function handle(Subscription $subscription, SubscriptionPlan $plan, User $actor): Subscription
    {
        if (! $subscription->canChangePlan() || $subscription->current_period_ends_at === null) {
            throw new LogicException('Only an active subscription with paid time left can change plan.');
        }

        $startsAt = CarbonImmutable::instance($subscription->current_period_ends_at);

        return DB::transaction(function () use ($subscription, $plan, $actor, $startsAt): Subscription {
            $subscription->update(['next_plan' => $plan === $subscription->plan ? null : $plan]);

            $this->recordActivity->handle(AuditEvent::SubscriptionPlanChangeScheduled, $subscription->business, $subscription, [
                'plan' => $plan->label(),
                'date' => Subscription::formatDate($startsAt),
            ], $actor);

            ScheduleSubscriptionRenewals::dispatch($subscription, $plan, $startsAt)->afterCommit();

            return $subscription;
        });
    }
}
