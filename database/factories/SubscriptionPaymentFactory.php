<?php

namespace Database\Factories;

use App\Enums\SubscriptionPlan;
use App\Models\Subscription;
use App\Models\SubscriptionPayment;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<SubscriptionPayment>
 */
class SubscriptionPaymentFactory extends Factory
{
    /**
     * Define the model's default state: a checkout that hasn't finished.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'subscription_id' => Subscription::factory(),
            'business_id' => fn (array $attributes) => Subscription::query()->whereKey($attributes['subscription_id'])->value('business_id'),
            'plan' => SubscriptionPlan::Business,
            'reference' => 'PC-'.strtoupper((string) str()->ulid()),
            'amount_kobo' => fn (array $attributes) => SubscriptionPlan::from($attributes['plan'] instanceof SubscriptionPlan ? $attributes['plan']->value : $attributes['plan'])->chargeKobo(),
            'currency' => 'NGN',
            'purpose' => SubscriptionPayment::PURPOSE_FIRST_PAYMENT,
            'status' => SubscriptionPayment::STATUS_PENDING,
        ];
    }

    /**
     * Indicate that the money was received.
     */
    public function paid(): static
    {
        return $this->state(fn (array $attributes) => [
            'status' => SubscriptionPayment::STATUS_SUCCESS,
            'paid_at' => now(),
            'card_brand' => 'visa',
            'card_last4' => '4081',
        ]);
    }

    /**
     * Indicate that the payment was a monthly renewal.
     */
    public function renewal(): static
    {
        return $this->state(fn (array $attributes) => [
            'purpose' => SubscriptionPayment::PURPOSE_RENEWAL,
        ]);
    }
}
