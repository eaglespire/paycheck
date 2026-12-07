<?php

namespace Database\Factories;

use App\Enums\BusinessRole;
use App\Models\Business;
use App\Models\BusinessInvitation;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<BusinessInvitation>
 */
class BusinessInvitationFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'business_id' => Business::factory(),
            'email' => fake()->unique()->safeEmail(),
            'role' => BusinessRole::Staff,
            'token_hash' => BusinessInvitation::hashToken(Str::random(64)),
            'invited_by_id' => null,
            'expires_at' => now()->addDays(7),
        ];
    }

    /**
     * Use a known plain token, so a test can open the invitation link.
     */
    public function withToken(string $token): static
    {
        return $this->state(fn (array $attributes) => [
            'token_hash' => BusinessInvitation::hashToken($token),
        ]);
    }

    /**
     * Indicate that the invitation link has expired.
     */
    public function expired(): static
    {
        return $this->state(fn (array $attributes) => [
            'expires_at' => now()->subMinute(),
        ]);
    }
}
