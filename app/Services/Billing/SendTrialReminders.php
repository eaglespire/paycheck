<?php

namespace App\Services\Billing;

use App\Enums\SubscriptionStatus;
use App\Models\Subscription;
use App\Notifications\TrialEndingSoon;

/**
 * Email each owner once, a few days before their free trial ends.
 */
class SendTrialReminders
{
    /**
     * @return int How many reminders were sent.
     */
    public function handle(): int
    {
        $sent = 0;

        Subscription::query()
            ->where('status', SubscriptionStatus::Trialing)
            ->whereNull('trial_reminder_sent_at')
            ->where('trial_ends_at', '>', now())
            ->where('trial_ends_at', '<=', now()->addDays(config()->integer('billing.trial_reminder_days')))
            ->with('business')
            ->chunkById(100, function ($subscriptions) use (&$sent): void {
                foreach ($subscriptions as $subscription) {
                    // Mark it first, so a failure part-way can't send a second email tomorrow.
                    $subscription->update(['trial_reminder_sent_at' => now()]);

                    if ($subscription->business->trashed()) {
                        continue;
                    }

                    $subscription->business->owner()?->notify(new TrialEndingSoon($subscription));
                    $sent++;
                }
            });

        return $sent;
    }
}
