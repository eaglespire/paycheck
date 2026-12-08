<?php

namespace App\Integrations\Paystack;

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
     * Start a request to Paystack with the secret key. Errors throw.
     */
    private function request(int $timeoutSeconds = 20): PendingRequest
    {
        $secretKey = config('services.paystack.secret_key');

        if (! is_string($secretKey) || $secretKey === '') {
            throw new RuntimeException('The Paystack secret key is not set. Add PAYSTACK_SECRET_KEY to .env.');
        }

        return Http::baseUrl(config()->string('services.paystack.base_url'))
            ->withToken($secretKey)
            ->acceptJson()
            ->timeout($timeoutSeconds)
            ->retry(2, 500, fn (Throwable $exception): bool => $exception instanceof ConnectionException
                || ($exception instanceof RequestException && $exception->response->serverError()), throw: false)
            ->throw();
    }
}
