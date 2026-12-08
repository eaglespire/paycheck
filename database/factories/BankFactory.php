<?php

namespace Database\Factories;

use App\Models\Bank;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<Bank>
 */
class BankFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $name = fake()->unique()->company().' Bank';

        return [
            'slug' => Str::slug($name),
            'name' => $name,
            'code' => fake()->numerify('###'),
            'currency' => 'NGN',
            'paystack_id' => fake()->unique()->numberBetween(1, 1_000_000),
            'is_active' => true,
            'supports_transfer' => true,
        ];
    }

    /**
     * Use a real Paystack slug and name, so config overrides for that bank apply.
     */
    public function slug(string $slug, ?string $name = null): static
    {
        return $this->state(fn (array $attributes) => [
            'slug' => $slug,
            'name' => $name ?? Str::headline($slug),
        ]);
    }

    /**
     * Indicate that the bank is no longer in Paystack's list.
     */
    public function inactive(): static
    {
        return $this->state(fn (array $attributes) => [
            'is_active' => false,
        ]);
    }

    /**
     * Indicate that accounts at the bank hold US dollars.
     */
    public function usd(): static
    {
        return $this->state(fn (array $attributes) => [
            'currency' => 'USD',
        ]);
    }

    /**
     * Indicate that the bank doesn't take transfers, so account names can't be looked up.
     */
    public function withoutTransfers(): static
    {
        return $this->state(fn (array $attributes) => [
            'supports_transfer' => false,
        ]);
    }
}
