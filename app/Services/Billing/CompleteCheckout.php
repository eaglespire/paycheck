<?php

namespace App\Services\Billing;

use App\Enums\AuditEvent;
use App\Enums\SubscriptionStatus;
use App\Integrations\Paystack\PaystackClient;
use App\Jobs\ScheduleSubscriptionRenewals;
use App\Models\Subscription;
use App\Models\SubscriptionPayment;
use App\Services\Activity\RecordActivity;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\RequestException;
use Illuminate\Support\Facades\Date;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use RuntimeException;

/**
 * Finish a checkout payment once Paystack says how it went.
 *
 * Called by the page Paystack sends the payer back to and by the charge.success
 * webhook, in either order, so it is safe to call more than once. Paystack is
 * always asked directly, so a forged callback can't unlock a plan.
 */
class CompleteCheckout
{
    public function __construct(
        private PaystackClient $paystack,
        private RecordActivity $recordActivity,
    ) {}

    /**
     * @return SubscriptionPayment|null The payment, or null when the reference isn't one of ours.
     *
     * @throws RequestException|ConnectionException|RuntimeException
     */
    public function handle(string $reference): ?SubscriptionPayment
    {
        $payment = SubscriptionPayment::query()
            ->where('reference', $reference)
            ->where('purpose', SubscriptionPayment::PURPOSE_FIRST_PAYMENT)
            ->first();

        if ($payment === null || $payment->isPaid()) {
            return $payment;
        }

        $transaction = $this->paystack->verifyTransaction($reference);
        $status = data_get($transaction, 'status');

        if ($status !== 'success') {
            if (in_array($status, ['failed', 'abandoned', 'reversed'], true)) {
                $payment->update(['status' => SubscriptionPayment::STATUS_FAILED]);
            }

            return $payment;
        }

        if ((int) data_get($transaction, 'amount') !== $payment->amount_kobo || data_get($transaction, 'currency') !== $payment->currency) {
            Log::error('Paystack checkout amount does not match the payment.', ['reference' => $reference]);

            return $payment;
        }

        return DB::transaction(fn (): SubscriptionPayment => $this->recordPayment($payment, $transaction));
    }

    /**
     * Save the payment and start the paid month, unless another request got there first.
     *
     * @param  array<string, mixed>  $transaction
     */
    private function recordPayment(SubscriptionPayment $payment, array $transaction): SubscriptionPayment
    {
        $payment = SubscriptionPayment::query()->whereKey($payment->getKey())->lockForUpdate()->sole();

        if ($payment->isPaid()) {
            return $payment;
        }

        $subscription = Subscription::query()->whereKey($payment->subscription_id)->lockForUpdate()->sole();
        $card = CardDetails::fromAuthorization(data_get($transaction, 'authorization'));
        $periodEndsAt = $subscription->nextPeriodStartsAt()->addMonthNoOverflow();

        $payment->update([
            'status' => SubscriptionPayment::STATUS_SUCCESS,
            'paid_at' => is_string(data_get($transaction, 'paid_at')) ? Date::parse(data_get($transaction, 'paid_at')) : now(),
            ...$card->forPayment(),
        ]);

        $subscription->update([
            'plan' => $payment->plan,
            'next_plan' => null,
            'status' => SubscriptionStatus::Active,
            'current_period_ends_at' => $periodEndsAt,
            'grace_ends_at' => null,
            'cancelled_at' => null,
            'paystack_customer_code' => data_get($transaction, 'customer.customer_code') ?? $subscription->paystack_customer_code,
            ...$card->forSubscription(),
        ]);

        $canRenew = $subscription->paystack_customer_code !== null && $subscription->paystack_authorization_code !== null;

        if (! $canRenew) {
            Log::warning('Paystack checkout card cannot be charged again, so the subscription will not renew.', ['reference' => $payment->reference]);
        }

        $this->recordActivity->handle(AuditEvent::SubscriptionStarted, $subscription->business, $subscription, [
            'plan' => $payment->plan->label(),
            'amount' => $payment->plan::formatKobo($payment->amount_kobo),
        ], $payment->user);

        if ($canRenew) {
            ScheduleSubscriptionRenewals::dispatch($subscription, $payment->plan, $periodEndsAt)->afterCommit();
        }

        return $payment;
    }
}
