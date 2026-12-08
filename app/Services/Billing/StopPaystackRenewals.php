<?php

namespace App\Services\Billing;

use App\Integrations\Paystack\PaystackClient;
use App\Models\Subscription;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\RequestException;
use RuntimeException;
use Throwable;

/**
 * Stop Paystack charging the card for a subscription and forget its code, so
 * later webhooks about it are ignored. Safe to call more than once.
 */
class StopPaystackRenewals
{
    public function __construct(private PaystackClient $paystack) {}

    /**
     * @throws RequestException|ConnectionException|RuntimeException
     */
    public function handle(Subscription $subscription): void
    {
        if ($subscription->paystack_subscription_code === null) {
            return;
        }

        $code = $subscription->paystack_subscription_code;
        $emailToken = $subscription->paystack_email_token
            ?? data_get($this->paystack->fetchSubscription($code), 'email_token');

        if (! is_string($emailToken) || $emailToken === '') {
            throw new RuntimeException("Paystack did not return the email token for subscription {$code}.");
        }

        // Forget the code first, so Paystack's own "disabled" webhook for it is ignored.
        $subscription->update(['paystack_subscription_code' => null, 'paystack_email_token' => null]);

        try {
            $this->paystack->disableSubscription($code, $emailToken);
        } catch (Throwable $exception) {
            // Paystack answers 400 or 404 when the subscription has already stopped.
            $alreadyStopped = $exception instanceof RequestException && in_array($exception->response->status(), [400, 404], true);

            if (! $alreadyStopped) {
                $subscription->update(['paystack_subscription_code' => $code, 'paystack_email_token' => $emailToken]);

                throw $exception;
            }
        }
    }
}
