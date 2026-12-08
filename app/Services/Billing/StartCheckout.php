<?php

namespace App\Services\Billing;

use App\Enums\SubscriptionPlan;
use App\Integrations\Paystack\PaystackClient;
use App\Models\Business;
use App\Models\SubscriptionPayment;
use App\Models\User;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\RequestException;
use RuntimeException;
use Throwable;

/**
 * Start paying for a plan on Paystack's checkout page.
 *
 * The first month is a one-off card payment carrying our reference and the
 * business in its metadata. Once it succeeds, CompleteCheckout sets up the
 * monthly renewals with the same card. Paystack keeps one customer per email,
 * so this is what keeps two businesses with the same owner apart.
 */
class StartCheckout
{
    public const METADATA_PURPOSE = 'subscription_checkout';

    public function __construct(private PaystackClient $paystack) {}

    /**
     * @return string The checkout URL to send the payer to.
     *
     * @throws RequestException|ConnectionException|RuntimeException
     */
    public function handle(Business $business, SubscriptionPlan $plan, User $payer): string
    {
        /** @var SubscriptionPayment $payment */
        $payment = $business->subscription()->sole()->payments()->create([
            'business_id' => $business->getKey(),
            'user_id' => $payer->getKey(),
            'plan' => $plan,
            'reference' => 'PC-'.strtoupper((string) str()->ulid()),
            'amount_kobo' => $plan->chargeKobo(),
            'currency' => 'NGN',
            'purpose' => SubscriptionPayment::PURPOSE_FIRST_PAYMENT,
            'status' => SubscriptionPayment::STATUS_PENDING,
        ]);

        try {
            return $this->paystack->initializeTransaction($payer->email, $payment->amount_kobo, $payment->reference, route('billing.callback'), [
                'purpose' => self::METADATA_PURPOSE,
                'business' => $business->ulid,
                'plan' => $plan->value,
                'cancel_action' => route('businesses.billing', $business),
            ]);
        } catch (Throwable $exception) {
            $payment->update(['status' => SubscriptionPayment::STATUS_FAILED]);

            throw $exception;
        }
    }
}
