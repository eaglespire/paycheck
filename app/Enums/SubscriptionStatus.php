<?php

namespace App\Enums;

/**
 * Where a business's subscription stands.
 *
 * Whether the business can add new work is worked out from the dates on the
 * subscription, not only the status, so access ends on time even if a
 * scheduled check runs late.
 */
enum SubscriptionStatus: string
{
    /** In the free trial. */
    case Trialing = 'trialing';

    /** Paid up. */
    case Active = 'active';

    /** A renewal failed; full access continues for the grace period. */
    case PastDue = 'past_due';

    /** Won't renew; full access continues until the paid month ends. */
    case Cancelled = 'cancelled';

    /** No trial and nothing paid: read-only. */
    case Expired = 'expired';

    /**
     * Get the label shown to users.
     */
    public function label(): string
    {
        return match ($this) {
            self::Trialing => __('Free trial'),
            self::Active => __('Active'),
            self::PastDue => __('Payment failed'),
            self::Cancelled => __('Cancelled'),
            self::Expired => __('Not subscribed'),
        };
    }
}
