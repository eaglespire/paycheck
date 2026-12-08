<?php

namespace App\Jobs;

use App\Models\Subscription;
use App\Services\Billing\StopPaystackRenewals;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Queue\Middleware\WithoutOverlapping;

/**
 * Stop Paystack retrying the card for a subscription that has ended.
 */
class StopSubscriptionRenewals implements ShouldQueue
{
    use Queueable;

    public int $tries = 5;

    /**
     * Skip the job if the subscription no longer exists.
     */
    public bool $deleteWhenMissingModels = true;

    public function __construct(public Subscription $subscription) {}

    /**
     * Get the seconds to wait before each retry.
     *
     * @return list<int>
     */
    public function backoff(): array
    {
        return [60, 300, 900, 3600];
    }

    /**
     * Never change one subscription on Paystack from two jobs at once.
     *
     * @return list<object>
     */
    public function middleware(): array
    {
        return [(new WithoutOverlapping("subscription:{$this->subscription->getKey()}"))->shared()->releaseAfter(30)];
    }

    public function handle(StopPaystackRenewals $stopPaystackRenewals): void
    {
        $stopPaystackRenewals->handle($this->subscription->refresh());
    }
}
