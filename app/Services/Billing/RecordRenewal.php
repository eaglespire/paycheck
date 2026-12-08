<?php

namespace App\Services\Billing;

use App\Enums\AuditEvent;
use App\Enums\SubscriptionStatus;
use App\Models\Subscription;
use App\Models\SubscriptionPayment;
use App\Services\Activity\RecordActivity;
use Illuminate\Support\Facades\Date;
use Illuminate\Support\Facades\DB;

/**
 * Record a monthly charge Paystack took for a subscription, from a paid
 * invoice. Each charge is saved once, however often Paystack reports it.
 */
class RecordRenewal
{
    public function __construct(private RecordActivity $recordActivity) {}

    /**
     * @param  array<string, mixed>  $invoice  The data of an invoice.update or invoice.create webhook.
     */
    public function handle(array $invoice): void
    {
        $code = data_get($invoice, 'subscription.subscription_code');
        $reference = data_get($invoice, 'transaction.reference') ?? data_get($invoice, 'invoice_code');

        if (! is_string($code) || ! is_string($reference) || ! filter_var(data_get($invoice, 'paid'), FILTER_VALIDATE_BOOLEAN)) {
            return;
        }

        DB::transaction(function () use ($invoice, $code, $reference): void {
            $subscription = Subscription::query()->where('paystack_subscription_code', $code)->lockForUpdate()->first();

            if ($subscription === null || SubscriptionPayment::query()->where('reference', $reference)->exists()) {
                return;
            }

            $plan = $subscription->next_plan ?? $subscription->plan;

            if ($plan === null) {
                return;
            }

            $card = CardDetails::fromAuthorization(data_get($invoice, 'authorization'));
            $amountKobo = (int) (data_get($invoice, 'amount') ?? data_get($invoice, 'transaction.amount') ?? $plan->chargeKobo());
            $nextPaymentDate = data_get($invoice, 'subscription.next_payment_date');
            $periodEndsAt = is_string($nextPaymentDate)
                ? Date::parse($nextPaymentDate)
                : $subscription->nextPeriodStartsAt()->addMonthNoOverflow();

            $subscription->payments()->create([
                'business_id' => $subscription->business_id,
                'plan' => $plan,
                'reference' => $reference,
                'amount_kobo' => $amountKobo,
                'currency' => 'NGN',
                'purpose' => SubscriptionPayment::PURPOSE_RENEWAL,
                'status' => SubscriptionPayment::STATUS_SUCCESS,
                'paid_at' => is_string(data_get($invoice, 'paid_at')) ? Date::parse(data_get($invoice, 'paid_at')) : now(),
                ...$card->forPayment(),
            ]);

            $planChanged = $subscription->plan !== $plan;

            $subscription->update([
                'plan' => $plan,
                'next_plan' => null,
                // A charge that slipped through just after cancelling extends the paid month but doesn't undo the cancellation.
                'status' => $subscription->status === SubscriptionStatus::Cancelled ? SubscriptionStatus::Cancelled : SubscriptionStatus::Active,
                'current_period_ends_at' => $periodEndsAt,
                'grace_ends_at' => null,
                ...$card->forSubscription(),
            ]);

            $this->recordActivity->handle(AuditEvent::SubscriptionRenewed, $subscription->business, $subscription, [
                'plan' => $plan->label(),
                'amount' => $plan::formatKobo($amountKobo),
            ]);

            if ($planChanged) {
                $this->recordActivity->handle(AuditEvent::SubscriptionPlanChanged, $subscription->business, $subscription, ['plan' => $plan->label()]);
            }
        });
    }
}
