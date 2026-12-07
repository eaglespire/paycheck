<?php

namespace Database\Factories;

use App\Enums\BusinessRole;
use App\Enums\BusinessType;
use App\Models\Business;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Business>
 */
class BusinessFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'type' => BusinessType::Business,
            'name' => fake()->company(),
            'rc_number' => null,
            'tin' => null,
            'is_professional_services' => false,
            'financial_year_start_month' => 1,
        ];
    }

    /**
     * Indicate that the business is an accounting practice.
     */
    public function practice(): static
    {
        return $this->state(fn (array $attributes) => [
            'type' => BusinessType::Practice,
            'is_professional_services' => true,
        ]);
    }

    /**
     * Add the given user to the business with the given role.
     */
    public function withMember(User $user, BusinessRole $role = BusinessRole::Owner): static
    {
        return $this->hasAttached($user, ['role' => $role], 'users');
    }
}
