<?php

namespace App\Integrations\Paystack;

use Carbon\CarbonInterface;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\PendingRequest;
use Illuminate\Http\Client\RequestException;
use Illuminate\Support\Facades\Http;
use RuntimeException;
use Throwable;

/**
 * A thin wrapper around the Paystack API. Keys come from config/services.php.
 */
class PaystackClient
{
    /**
     * Stop following cursors after this many pages, in case Paystack keeps returning one.
     */
    private const MAX_PAGES = 50;

    /**
     * Get every bank Paystack lists for a country, following its cursor pages.
     *
     * Paystack doesn't promise every field on every bank, so the optional ones may be missing.
     *
     * @return list<array{id: int, name: string, slug: string, code: string, currency?: string, active?: bool, supports_transfer?: bool, is_deleted?: bool|null}>
     */
    public function listBanks(string $country = 'nigeria'): array
    {
        $banks = [];
        $cursor = null;

        for ($page = 0; $page < self::MAX_PAGES; $page++) {
            $response = $this->request()->get('/bank', array_filter([
                'country' => $country,
                'use_cursor' => 'true',
                'perPage' => 100,
                'next' => $cursor,
            ]));

            array_push($banks, ...$response->json('data', []));

            $cursor = $response->json('meta.next');

            if (! $cursor) {
                return $banks;
            }
        }

        throw new RuntimeException('Paystack kept returning more bank pages than expected.');
    }

    /**
     * Get the name a bank holds for a Nigerian account number.
     *
     * Paystack answers 422 when the bank can't find the number. In test mode it
     * allows only three real lookups a day, then answers 429.
     *
     * @throws RequestException when Paystack answers with an error
     * @throws ConnectionException when Paystack can't be reached in time
     * @throws RuntimeException when the secret key is not set
     */
    public function resolveAccountName(string $accountNumber, string $bankCode): string
    {
        $response = $this->request(timeoutSeconds: 10)->get('/bank/resolve', [
            'account_number' => $accountNumber,
            'bank_code' => $bankCode,
        ]);

        return trim((string) preg_replace('/\s+/', ' ', (string) $response->json('data.account_name')));
    }

    /**
     * Start a one-off card payment on Paystack's checkout page.
     *
     * @param  array<string, mixed>  $metadata  Our own data, returned on the payment's webhook.
     * @return string The checkout URL to send the customer to.
     *
     * @throws RequestException|ConnectionException|RuntimeException
     */
    public function initializeTransaction(string $email, int $amountKobo, string $reference, string $callbackUrl, array $metadata): string
    {
        return (string) $this->request()->post('/transaction/initialize', [
            'email' => $email,
            'amount' => $amountKobo,
            'currency' => 'NGN',
            'reference' => $reference,
            'callback_url' => $callbackUrl,
            'channels' => ['card'],
            'metadata' => $metadata,
        ])->json('data.authorization_url');
    }

    /**
     * Ask Paystack how a payment went.
     *
     * @return array<string, mixed> The transaction, including status, amount, metadata, customer and authorization.
     *
     * @throws RequestException|ConnectionException|RuntimeException
     */
    public function verifyTransaction(string $reference): array
    {
        return (array) $this->request()->get('/transaction/verify/'.rawurlencode($reference))->json('data');
    }

    /**
     * Create a plan on Paystack.
     *
     * @return string The new plan's code.
     *
     * @throws RequestException|ConnectionException|RuntimeException
     */
    public function createPlan(string $name, int $amountKobo, string $interval): string
    {
        return (string) $this->request(retry: false)->post('/plan', [
            'name' => $name,
            'amount' => $amountKobo,
            'interval' => $interval,
            'currency' => 'NGN',
        ])->json('data.plan_code');
    }

    /**
     * Subscribe a customer to a plan with a card they have already paid with.
     *
     * @return array<string, mixed> The subscription, including subscription_code, email_token and next_payment_date.
     *
     * @throws RequestException|ConnectionException|RuntimeException
     */
    public function createSubscription(string $customerCode, string $planCode, string $authorizationCode, CarbonInterface $startDate): array
    {
        return (array) $this->request(retry: false)->post('/subscription', [
            'customer' => $customerCode,
            'plan' => $planCode,
            'authorization' => $authorizationCode,
            'start_date' => $startDate->toIso8601String(),
        ])->json('data');
    }

    /**
     * Get a subscription's current state from Paystack.
     *
     * @return array<string, mixed> Including status and next_payment_date.
     *
     * @throws RequestException|ConnectionException|RuntimeException
     */
    public function fetchSubscription(string $subscriptionCode): array
    {
        return (array) $this->request()->get('/subscription/'.rawurlencode($subscriptionCode))->json('data');
    }

    /**
     * Stop a subscription from renewing.
     *
     * @throws RequestException|ConnectionException|RuntimeException
     */
    public function disableSubscription(string $subscriptionCode, string $emailToken): void
    {
        $this->request()->post('/subscription/disable', [
            'code' => $subscriptionCode,
            'token' => $emailToken,
        ]);
    }

    /**
     * Get a Paystack page where the customer can change the card a subscription uses.
     *
     * @throws RequestException|ConnectionException|RuntimeException
     */
    public function subscriptionCardUpdateLink(string $subscriptionCode): string
    {
        return (string) $this->request()->get('/subscription/'.rawurlencode($subscriptionCode).'/manage/link')->json('data.link');
    }

    /**
     * Start a request to Paystack with the secret key. Errors throw.
     *
     * Pass retry: false for calls that create something without a reference of
     * ours, where repeating a call whose answer was lost could create it twice.
     */
    private function request(int $timeoutSeconds = 20, bool $retry = true): PendingRequest
    {
        $secretKey = config('services.paystack.secret_key');

        if (! is_string($secretKey) || $secretKey === '') {
            throw new RuntimeException('The Paystack secret key is not set. Add PAYSTACK_SECRET_KEY to .env.');
        }

        return Http::baseUrl(config()->string('services.paystack.base_url'))
            ->withToken($secretKey)
            ->acceptJson()
            ->timeout($timeoutSeconds)
            ->retry($retry ? 2 : 1, 500, fn (Throwable $exception): bool => $exception instanceof ConnectionException
                || ($exception instanceof RequestException && $exception->response->serverError()), throw: false)
            ->throw();
    }
}
