<?php

namespace Database\Factories;

use App\Enums\LinkRequestStatus;
use App\Models\Business;
use App\Models\PracticeLinkRequest;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<PracticeLinkRequest>
 */
class PracticeLinkRequestFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'practice_id' => Business::factory()->practice(),
            'email' => fake()->unique()->safeEmail(),
            'token_hash' => PracticeLinkRequest::hashToken(Str::random(64)),
            'requested_by_id' => null,
            'status' => LinkRequestStatus::Pending,
            'expires_at' => now()->addDays(7),
        ];
    }

    /**
     * Use a known plain token, so a test can open the request link.
     */
    public function withToken(string $token): static
    {
        return $this->state(fn (array $attributes) => [
            'token_hash' => PracticeLinkRequest::hashToken($token),
        ]);
    }

    /**
     * Indicate that the request's link has run out.
     */
    public function expired(): static
    {
        return $this->state(fn (array $attributes) => [
            'expires_at' => now()->subMinute(),
        ]);
    }

    /**
     * Indicate that the owner declined the request.
     */
    public function declined(): static
    {
        return $this->state(fn (array $attributes) => [
            'status' => LinkRequestStatus::Declined,
            'responded_at' => now(),
        ]);
    }
}
