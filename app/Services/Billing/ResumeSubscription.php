<?php

namespace App\Services\Billing;

use App\Enums\AuditEvent;
use App\Enums\SubscriptionStatus;
use App\Jobs\ScheduleSubscriptionRenewals;
use App\Models\Subscription;
use App\Models\User;
use App\Services\Activity\RecordActivity;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;
use LogicException;

/**
 * Turn a cancelled subscription back on before its paid month ends. The card
 * on file is next charged when that month ends, so nothing is paid twice.
 */
class ResumeSubscription
{
    public function __construct(private RecordActivity $recordActivity) {}

    public function handle(Subscription $subscription, User $actor): Subscription
    {
        if (! $subscription->canResume() || $subscription->plan === null || $subscription->current_period_ends_at === null) {
            throw new LogicException('Only a cancelled subscription with paid time left can be resumed.');
        }

        return DB::transaction(function () use ($subscription, $actor): Subscription {
            $subscription->update(['status' => SubscriptionStatus::Active, 'cancelled_at' => null]);

            $this->recordActivity->handle(AuditEvent::SubscriptionResumed, $subscription->business, $subscription, [], $actor);

            ScheduleSubscriptionRenewals::dispatch($subscription, $subscription->plan, CarbonImmutable::instance($subscription->current_period_ends_at))->afterCommit();

            return $subscription;
        });
    }
}
