<?php

namespace App\Jobs;

use App\Models\PaystackEvent;
use App\Services\Billing\HandlePaystackEvent;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Throwable;

/**
 * Act on a stored Paystack webhook in the background, so Paystack gets its
 * reply at once. Failures are kept on the event and retried.
 */
class ProcessPaystackEvent implements ShouldQueue
{
    use Queueable;

    public int $tries = 5;

    public function __construct(public PaystackEvent $paystackEvent) {}

    /**
     * Get the seconds to wait before each retry.
     *
     * @return list<int>
     */
    public function backoff(): array
    {
        return [30, 120, 600, 3600];
    }

    public function handle(HandlePaystackEvent $handlePaystackEvent): void
    {
        $event = $this->paystackEvent->refresh();

        if ($event->processed_at !== null) {
            return;
        }

        $event->increment('attempts');

        try {
            $handlePaystackEvent->handle($event);
        } catch (Throwable $exception) {
            $event->update(['last_error' => mb_substr($exception->getMessage(), 0, 1000)]);

            throw $exception;
        }

        $event->update(['processed_at' => now(), 'last_error' => null]);
    }
}
