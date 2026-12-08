<?php

namespace App\Services\Billing;

use App\Enums\AuditEvent;
use App\Enums\SubscriptionStatus;
use App\Models\Subscription;
use App\Services\Activity\RecordActivity;
use Illuminate\Support\Facades\DB;

/**
 * Record a subscription stopped on Paystack's side: from the "manage
 * subscription" link in Paystack's emails, or after repeated failed charges.
 * The paid month still runs to its end.
 */
class RecordPaystackCancellation
{
    public function __construct(private RecordActivity $recordActivity) {}

    /**
     * @param  array<string, mixed>  $data  The data of a subscription.not_renew or subscription.disable webhook.
     */
    public function handle(array $data): void
    {
        $code = data_get($data, 'subscription_code');

        if (! is_string($code)) {
            return;
        }

        DB::transaction(function () use ($code): void {
            $subscription = Subscription::query()->where('paystack_subscription_code', $code)->lockForUpdate()->first();

            // Failed renewals are already in their grace period, which decides when access ends.
            if ($subscription === null || $subscription->status !== SubscriptionStatus::Active) {
                return;
            }

            $subscription->update([
                'status' => SubscriptionStatus::Cancelled,
                'cancelled_at' => now(),
                'next_plan' => null,
            ]);

            $this->recordActivity->handle(AuditEvent::SubscriptionCancelled, $subscription->business, $subscription, [
                'date' => Subscription::formatDate($subscription->current_period_ends_at),
                'via' => 'paystack',
            ]);
        });
    }
}
