<?php

namespace App\Services\Billing;

use App\Enums\BusinessRole;
use App\Enums\SubscriptionStatus;
use App\Models\Business;
use App\Models\Subscription;
use App\Models\User;

/**
 * Give a new business its subscription.
 *
 * Only an owner's first business gets the free trial. Businesses they deleted
 * still count, so deleting and starting again can't restart it.
 */
class OpenSubscription
{
    public function handle(Business $business, User $owner): Subscription
    {
        $ownsAnotherBusiness = $owner->businesses()
            ->withTrashed()
            ->wherePivot('role', BusinessRole::Owner)
            ->whereKeyNot($business->getKey())
            ->exists();

        return $business->subscription()->create($ownsAnotherBusiness
            ? ['status' => SubscriptionStatus::Expired]
            : ['status' => SubscriptionStatus::Trialing, 'trial_ends_at' => now()->addDays(config()->integer('billing.trial_days'))]);
    }
}
