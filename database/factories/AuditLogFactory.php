<?php

namespace Database\Factories;

use App\Enums\AuditEvent;
use App\Models\AuditLog;
use App\Models\Business;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<AuditLog>
 */
class AuditLogFactory extends Factory
{
    /**
     * Define the model's default state: someone added a bank account.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'business_id' => Business::factory(),
            'actor_type' => 'user',
            'actor_id' => User::factory(),
            'event' => AuditEvent::BankAccountAdded,
            'properties' => ['label' => 'GTBank ··'.fake()->numerify('####')],
            'ip_address' => fake()->ipv4(),
            'user_agent' => 'Mozilla/5.0 (Macintosh; Intel Mac OS X 10_15_7) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/131.0.0.0 Safari/537.36',
        ];
    }

    /**
     * Indicate that an automatic job did it, not a person.
     */
    public function bySystem(): static
    {
        return $this->state(fn (array $attributes) => [
            'actor_type' => null,
            'actor_id' => null,
        ]);
    }

    /**
     * Set when the entry was written.
     */
    public function at(mixed $createdAt): static
    {
        return $this->state(fn (array $attributes) => [
            'created_at' => $createdAt,
        ]);
    }
}
