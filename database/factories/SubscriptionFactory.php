<?php

namespace Database\Factories;

use App\Enums\SubscriptionPlan;
use App\Enums\SubscriptionStatus;
use App\Models\Business;
use App\Models\Subscription;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Subscription>
 */
class SubscriptionFactory extends Factory
{
    /**
     * Define the model's default state: a free trial with most of its time left.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'business_id' => Business::factory(),
            'status' => SubscriptionStatus::Trialing,
            'trial_ends_at' => now()->addDays(10),
        ];
    }

    /**
     * Indicate that the business pays for a plan by card, renewing on Paystack.
     */
    public function active(SubscriptionPlan $plan = SubscriptionPlan::Business): static
    {
        return $this->state(fn (array $attributes) => [
            'plan' => $plan,
            'status' => SubscriptionStatus::Active,
            'trial_ends_at' => null,
            'current_period_ends_at' => now()->addDays(20),
            'paystack_customer_code' => 'CUS_'.fake()->unique()->lexify('??????????'),
            'paystack_subscription_code' => 'SUB_'.fake()->unique()->lexify('??????????'),
            'paystack_email_token' => fake()->lexify('????????????'),
            'paystack_authorization_code' => 'AUTH_'.fake()->lexify('??????????'),
            'card_brand' => 'visa',
            'card_last4' => '4081',
            'card_expires' => '12/2030',
        ]);
    }

    /**
     * Indicate that a renewal failed and the grace period is running.
     */
    public function pastDue(SubscriptionPlan $plan = SubscriptionPlan::Business): static
    {
        return $this->active($plan)->state(fn (array $attributes) => [
            'status' => SubscriptionStatus::PastDue,
            'current_period_ends_at' => now()->subDay(),
            'grace_ends_at' => now()->addDays(6),
        ]);
    }

    /**
     * Indicate that the owner cancelled, with paid time left.
     */
    public function cancelled(SubscriptionPlan $plan = SubscriptionPlan::Business): static
    {
        return $this->active($plan)->state(fn (array $attributes) => [
            'status' => SubscriptionStatus::Cancelled,
            'cancelled_at' => now()->subDay(),
            'paystack_subscription_code' => null,
            'paystack_email_token' => null,
        ]);
    }

    /**
     * Indicate that the business has no trial or plan left.
     */
    public function expired(): static
    {
        return $this->state(fn (array $attributes) => [
            'status' => SubscriptionStatus::Expired,
            'trial_ends_at' => null,
        ]);
    }
}
