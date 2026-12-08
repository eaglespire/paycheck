<?php

namespace App\Services\Billing;

use App\Models\PaystackEvent;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\RequestException;
use RuntimeException;

/**
 * Act on a Paystack webhook. Events we don't use are ignored.
 */
class HandlePaystackEvent
{
    public function __construct(
        private CompleteCheckout $completeCheckout,
        private RecordRenewal $recordRenewal,
        private RecordFailedPayment $recordFailedPayment,
        private RecordPaystackCancellation $recordPaystackCancellation,
    ) {}

    /**
     * @throws RequestException|ConnectionException|RuntimeException
     */
    public function handle(PaystackEvent $event): void
    {
        $data = $event->data();

        match ($event->event) {
            'charge.success' => $this->completeCheckoutFor($data),
            'invoice.create', 'invoice.update' => $this->recordRenewal->handle($data),
            'invoice.payment_failed' => $this->recordFailedPayment->handle($data),
            'subscription.not_renew', 'subscription.disable' => $this->recordPaystackCancellation->handle($data),
            default => null,
        };
    }

    /**
     * Finish a checkout we started. Renewal charges also send charge.success,
     * but those are recorded from their invoice, which says which subscription
     * they paid for.
     *
     * @param  array<string, mixed>  $data
     */
    private function completeCheckoutFor(array $data): void
    {
        $metadata = data_get($data, 'metadata');

        if (is_string($metadata)) {
            $metadata = json_decode($metadata, true);
        }

        $reference = data_get($data, 'reference');

        if (data_get($metadata, 'purpose') === StartCheckout::METADATA_PURPOSE && is_string($reference)) {
            $this->completeCheckout->handle($reference);
        }
    }
}
