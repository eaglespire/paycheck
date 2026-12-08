<?php

namespace App\Enums;

use Illuminate\Support\Number;

/**
 * A subscription plan. Prices, features and limits live in config/plans.php.
 */
enum SubscriptionPlan: string
{
    case Starter = 'starter';
    case Business = 'business';
    case Compliance = 'compliance';
    case Accountant = 'accountant';

    /**
     * Get the plans a business can choose on the Billing page, cheapest first.
     *
     * @return list<self>
     */
    public static function available(): array
    {
        return array_values(array_filter(self::cases(), fn (self $plan): bool => $plan->isAvailable()));
    }

    /**
     * Get the plan's name, like "Business".
     */
    public function label(): string
    {
        return config()->string("plans.plans.{$this->value}.name");
    }

    /**
     * Determine whether businesses can choose the plan.
     */
    public function isAvailable(): bool
    {
        return config()->boolean("plans.plans.{$this->value}.available");
    }

    /**
     * Get the plan's monthly price in kobo, before any VAT.
     */
    public function priceKobo(): int
    {
        return config()->integer("plans.plans.{$this->value}.amount_kobo");
    }

    /**
     * Get the amount charged each month in kobo, with VAT added when it is switched on.
     */
    public function chargeKobo(): int
    {
        if (! config()->boolean('billing.vat.enabled')) {
            return $this->priceKobo();
        }

        return (int) round($this->priceKobo() * (1 + config()->float('billing.vat.rate_percent') / 100));
    }

    /**
     * Get the monthly charge for people to read, like "₦25,000".
     */
    public function formattedCharge(): string
    {
        return self::formatKobo($this->chargeKobo());
    }

    /**
     * Format an amount in kobo as naira, like "₦25,000" or "₦7,500.50".
     */
    public static function formatKobo(int $kobo): string
    {
        return (string) Number::currency($kobo / 100, 'NGN', 'en_NG', $kobo % 100 === 0 ? 0 : 2);
    }

    /**
     * Get the one-line description shown under the plan's name.
     */
    public function description(): string
    {
        return config()->string("plans.plans.{$this->value}.description");
    }

    /**
     * Get the plan's selling points.
     *
     * @return list<string>
     */
    public function features(): array
    {
        /** @var list<string> */
        return config()->array("plans.plans.{$this->value}.features");
    }

    /**
     * Get one of the plan's limits, or null when it is unlimited.
     */
    public function limit(string $name): ?int
    {
        $limit = config("plans.plans.{$this->value}.limits.{$name}");

        return is_int($limit) ? $limit : null;
    }
}
