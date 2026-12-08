<?php

namespace App\Services\Billing;

use App\Enums\AuditEvent;
use App\Enums\SubscriptionStatus;
use App\Models\Subscription;
use App\Models\SubscriptionPayment;
use App\Notifications\SubscriptionPaymentFailed;
use App\Services\Activity\RecordActivity;
use Illuminate\Support\Facades\DB;

/**
 * Record that a renewal wasn't paid.
 *
 * The first failure starts the grace period and emails the owner. Paystack
 * keeps retrying; later failures in the same grace period change nothing.
 */
class RecordFailedPayment
{
    public function __construct(private RecordActivity $recordActivity) {}

    /**
     * @param  array<string, mixed>  $invoice  The data of an invoice.payment_failed webhook.
     */
    public function handle(array $invoice): void
    {
        $code = data_get($invoice, 'subscription.subscription_code');
        $subscription = is_string($code) ? Subscription::query()->where('paystack_subscription_code', $code)->first() : null;
        $reference = data_get($invoice, 'transaction.reference');
        $amountKobo = data_get($invoice, 'amount');

        if ($subscription !== null) {
            $this->forSubscription(
                $subscription,
                is_numeric($amountKobo) ? (int) $amountKobo : null,
                is_string($reference) ? $reference : null,
                CardDetails::fromAuthorization(data_get($invoice, 'authorization')),
            );
        }
    }

    /**
     * Start the grace period for a subscription whose renewal wasn't paid.
     */
    public function forSubscription(Subscription $subscription, ?int $amountKobo = null, ?string $reference = null, ?CardDetails $card = null): void
    {
        $startedGracePeriod = DB::transaction(function () use ($subscription, $amountKobo, $reference, $card): bool {
            $subscription = Subscription::query()->whereKey($subscription->getKey())->lockForUpdate()->sole();
            $plan = $subscription->next_plan ?? $subscription->plan;

            if ($plan === null) {
                return false;
            }

            $amountKobo ??= $plan->chargeKobo();

            if ($reference !== null && ! SubscriptionPayment::query()->where('reference', $reference)->exists()) {
                $subscription->payments()->create([
                    'business_id' => $subscription->business_id,
                    'plan' => $plan,
                    'reference' => $reference,
                    'amount_kobo' => $amountKobo,
                    'currency' => 'NGN',
                    'purpose' => SubscriptionPayment::PURPOSE_RENEWAL,
                    'status' => SubscriptionPayment::STATUS_FAILED,
                    ...($card?->forPayment() ?? []),
                ]);
            }

            if ($subscription->status !== SubscriptionStatus::Active) {
                return false;
            }

            $subscription->update([
                'status' => SubscriptionStatus::PastDue,
                'grace_ends_at' => now()->addDays(config()->integer('billing.grace_days')),
            ]);

            $this->recordActivity->handle(AuditEvent::SubscriptionPaymentFailed, $subscription->business, $subscription, [
                'plan' => $plan->label(),
                'amount' => $plan::formatKobo($amountKobo),
            ]);

            return true;
        });

        if ($startedGracePeriod) {
            $subscription->refresh()->business->owner()?->notify(new SubscriptionPaymentFailed($subscription));
        }
    }
}
